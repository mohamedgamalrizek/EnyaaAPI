<?php

namespace App\Http\Controllers\Api\V1;

use App\CentralLogics\Helpers;
use App\Http\Controllers\Controller;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AppointmentStatusLogController extends Controller
{
    public function getDataPeg(Request $request)
    {
        $deleted = $request->boolean('deleted');
        $query = $this->logQuery()
            ->join('appointments', 'appointments.id', '=', 'appointment_status_log.appointment_id')
            ->addSelect('appointments.doct_id');

        if ($deleted) {
            $this->authorizeManagement($request, $query);
            $query->whereNotNull('appointment_status_log.deleted_at')
                ->orderByDesc('appointment_status_log.deleted_at');
        } else {
            $query->whereNull('appointment_status_log.deleted_at')
                ->orderByDesc('appointment_status_log.created_at');
        }

        if ($request->filled('doctor_id')) {
            $query->where('appointments.doct_id', $request->input('doctor_id'));
        }

        if ($request->filled('start_date')) {
            $query->whereDate('appointment_status_log.created_at', '>=', $request->input('start_date'));
        }

        if ($request->filled('end_date')) {
            $query->whereDate('appointment_status_log.created_at', '<=', $request->input('end_date'));
        }

        if ($request->filled('status')) {
            $query->whereIn('appointment_status_log.status', array_map('trim', explode(',', $request->input('status'))));
        }

        if ($request->filled('search')) {
            $search = '%' . $request->input('search') . '%';
            $query->where(function (Builder $query) use ($search) {
                $query->where('appointment_status_log.user_id', 'like', $search)
                    ->orWhereRaw("CONCAT(patients.f_name, ' ', patients.l_name) LIKE ?", [$search])
                    ->orWhere('appointment_status_log.status', 'like', $search)
                    ->orWhere('appointment_status_log.notes', 'like', $search)
                    ->orWhere('appointment_status_log.appointment_id', 'like', $search)
                    ->orWhere('appointment_status_log.patient_id', 'like', $search);
            });
        }

        $start = max(0, $request->integer('start'));
        $limit = min(100, max(1, $request->integer('end', $start + 49) - $start + 1));

        return response()->json([
            'response' => 200,
            'total_record' => (clone $query)->reorder()->count(),
            'data' => $query->orderByDesc('appointment_status_log.id')->skip($start)->take($limit)->get(),
        ]);
    }

    public function getDataById($id)
    {
        $data = $this->logQuery()->whereNull('appointment_status_log.deleted_at')
            ->where('appointment_status_log.id', $id)->first();

        return response()->json(['response' => 200, 'data' => $data]);
    }

    public function getData()
    {
        $data = $this->logQuery()->whereNull('appointment_status_log.deleted_at')
            ->orderByDesc('appointment_status_log.created_at')->get();

        return response()->json(['response' => 200, 'data' => $data]);
    }

    public function trash(Request $request, int $id)
    {
        $updated = $this->managedEntry($request, $id)->whereNull('deleted_at')
            ->update(['deleted_at' => now()]);
        abort_unless($updated, 404, 'السجل غير موجود في سجل الحالات');

        return Helpers::successResponse('تم نقل السجل إلى الحالات المحذوفة');
    }

    public function restore(Request $request, int $id)
    {
        $updated = $this->managedEntry($request, $id)->whereNotNull('deleted_at')
            ->update(['deleted_at' => null]);
        abort_unless($updated, 404, 'السجل غير موجود في الحالات المحذوفة');

        return Helpers::successResponse('تم استرجاع السجل');
    }

    public function destroy(Request $request, int $id)
    {
        $deleted = $this->managedEntry($request, $id)->whereNotNull('deleted_at')->delete();
        abort_unless($deleted, 404, 'السجل غير موجود في الحالات المحذوفة');

        return Helpers::successResponse('تم حذف السجل نهائيًا');
    }

    private function logQuery(): Builder
    {
        return DB::table('appointment_status_log')
            ->select('appointment_status_log.*', 'patients.f_name', 'patients.l_name')
            ->join('patients', 'patients.id', '=', 'appointment_status_log.patient_id');
    }

    private function managedEntry(Request $request, int $id): Builder
    {
        $query = DB::table('appointment_status_log')->where('id', $id);
        $this->authorizeManagement($request, $query);

        return $query;
    }

    private function authorizeManagement(Request $request, Builder $query): void
    {
        $user = $request->user('sanctum');
        abort_unless($user, 401, 'سجل الدخول لعرض الحالات المحذوفة أو تعديلها');
        $userId = $user->id;
        $roles = DB::table('users_role_assign')
            ->join('roles', 'roles.id', '=', 'users_role_assign.role_id')
            ->where('users_role_assign.user_id', $userId)
            ->pluck('roles.id', 'roles.name');

        if ($roles->keys()->contains(fn ($name) => strtolower($name) === 'admin')) {
            return;
        }

        $allowed = DB::table('role_permission')
            ->join('permission', 'permission.id', '=', 'role_permission.permission_id')
            ->whereIn('role_permission.role_id', $roles->values())
            ->where('permission.name', 'APPOINTMENT_DELETE')
            ->exists();
        abort_unless($allowed, 403, 'ليس لديك صلاحية حذف سجلات الحالات أو استرجاعها');

        if ($roles->keys()->contains(fn ($name) => strtolower($name) === 'doctor')) {
            $query->whereIn('appointment_status_log.appointment_id', DB::table('appointments')
                ->select('id')->where('doct_id', $userId));
        }
    }
}
