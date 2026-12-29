<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PatientFormController extends Controller
{
    // Must match the template keys in the admin panel (src/Pages/PatientForms/templates.js).
    private const FORM_KEYS = ['assessment', 'orthopedic', 'consent', 'discontinuation'];

    public function getDataByPatientId(Request $request, int $id)
    {
        $this->authorizePatient($request, $id, ['FILE_VIEW']);
        $patient = DB::table('patients')->select('id', 'f_name', 'l_name', 'gender', 'dob', 'phone')
            ->where('id', $id)->first();
        abort_unless($patient, 404, 'المريض غير موجود');

        $forms = DB::table('patient_forms')
            ->leftJoin('users', 'users.id', '=', 'patient_forms.updated_by')
            ->select('patient_forms.*', 'users.f_name as updated_by_f_name', 'users.l_name as updated_by_l_name')
            ->where('patient_forms.patient_id', $id)
            ->get()
            ->each(fn ($form) => $form->data = json_decode($form->data));

        return response()->json(['response' => 200, 'patient' => $patient, 'data' => $forms]);
    }

    public function saveData(Request $request)
    {
        $input = $request->validate([
            'patient_id' => 'required|integer|min:1',
            'form_key' => ['required', Rule::in(self::FORM_KEYS)],
            'data' => 'required|json|max:3000000',
            // Version the user opened; 0 when the form has never been saved.
            'version' => 'required|integer|min:0',
        ]);
        $patientId = (int) $input['patient_id'];
        $this->authorizePatient($request, $patientId, ['FILE_ADD', 'FILE_UPDATE']);
        abort_unless(is_object(json_decode($input['data'])), 422, 'بيانات النموذج غير صحيحة');

        try {
            $version = DB::transaction(function () use ($request, $input, $patientId) {
                // Locking the patient keeps a concurrent patient deletion from leaving orphan forms.
                abort_unless(DB::table('patients')->where('id', $patientId)->lockForUpdate()->first(), 404, 'المريض غير موجود');
                $form = DB::table('patient_forms')->where('patient_id', $patientId)
                    ->where('form_key', $input['form_key'])->lockForUpdate()->first();
                $this->assertVersion((int) $input['version'], $form ? (int) $form->version : 0);

                $values = [
                    'data' => $input['data'],
                    'version' => $input['version'] + 1,
                    'updated_by' => $request->user()->id,
                    'updated_at' => now(),
                ];
                if ($form) {
                    DB::table('patient_forms')->where('id', $form->id)->update($values);
                } else {
                    DB::table('patient_forms')->insert($values + [
                        'patient_id' => $patientId,
                        'form_key' => $input['form_key'],
                        'created_by' => $request->user()->id,
                        'created_at' => now(),
                    ]);
                }

                return $values['version'];
            });
        } catch (UniqueConstraintViolationException) {
            $this->assertVersion(0, 1);
        }

        return response()->json(['response' => 200, 'status' => true, 'message' => 'successfully', 'version' => $version]);
    }

    private function assertVersion(int $opened, int $current): void
    {
        abort_unless($opened === $current, 409, 'النموذج اتعدل من مستخدم تاني بعد ما فتحته. حدّث النموذج قبل الحفظ.');
    }

    /** Admins see everyone; other staff need a permission, and doctors only reach their own patients. */
    private function authorizePatient(Request $request, int $patientId, array $permissions): void
    {
        $userId = $request->user()->id;
        $roles = DB::table('users_role_assign')
            ->join('roles', 'roles.id', '=', 'users_role_assign.role_id')
            ->where('users_role_assign.user_id', $userId)
            ->pluck('roles.id', 'roles.name');
        $hasRole = fn (string $role) => $roles->keys()->contains(fn ($name) => strtolower($name) === $role);
        if ($hasRole('admin')) {
            return;
        }

        $allowed = DB::table('role_permission')
            ->join('permission', 'permission.id', '=', 'role_permission.permission_id')
            ->whereIn('role_permission.role_id', $roles->values())
            ->whereIn('permission.name', $permissions)
            ->exists();
        abort_unless($allowed, 403, 'ليس لديك صلاحية على نماذج المرضى');

        if ($hasRole('doctor')) {
            abort_unless(DB::table('appointments')->where('doct_id', $userId)->where('patient_id', $patientId)->exists(),
                403, 'المريض ليس لديه حجز معك');
        }
    }
}
