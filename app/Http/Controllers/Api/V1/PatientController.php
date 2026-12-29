<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\PatientModel;
use Illuminate\Support\Facades\Validator;
use App\CentralLogics\Helpers;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
class PatientController extends Controller
{
    public function deleteData(Request $request)
    {
        // JSON IDs may be numbers while text inputs send strings.
        foreach (['id', 'confirmation'] as $field) {
            if (is_int($request->input($field))) {
                $request->merge([$field => (string) $request->input($field)]);
            }
        }
        $request->validate(['id' => 'required|integer|min:1', 'confirmation' => 'required|integer|same:id']);
        $roles = DB::table('users_role_assign')->join('roles', 'roles.id', '=', 'users_role_assign.role_id')
            ->where('users_role_assign.user_id', $request->user()->id)->pluck('roles.id', 'roles.name');
        $allowed = $roles->keys()->contains(fn ($name) => strtolower($name) === 'admin')
            || DB::table('role_permission')->join('permission', 'permission.id', '=', 'role_permission.permission_id')
                ->whereIn('role_permission.role_id', $roles->values())->where('permission.name', 'PATIENT_DELETE')->exists();
        abort_unless($allowed, 403, 'You do not have permission to delete patients.');

        $files = DB::transaction(function () use ($request) {
            $patient = DB::table('patients')->where('id', $request->id)->lockForUpdate()->first();
            abort_unless($patient, 404, 'Patient not found.');
            $appointments = DB::table('appointments')->where('patient_id', $patient->id)->lockForUpdate()->pluck('id');
            $related = fn ($table) => DB::table($table)->where(function ($q) use ($patient, $appointments) {
                $q->where('patient_id', $patient->id)->orWhereIn('appointment_id', $appointments);
            });
            $prescriptions = $related('prescription')->lockForUpdate()->get();
            $invoices = $related('appointment_invoice')->lockForUpdate()->pluck('id');
            $transactions = $related('all_transaction')->lockForUpdate()->pluck('id');
            $patientFiles = DB::table('patient_files')->where('patient_id', $patient->id)->lockForUpdate()->get();
            $files = $patientFiles->pluck('file')->merge($prescriptions->pluck('pdf_file'))->push($patient->image)
                ->filter(fn ($file) => $file && $file !== 'def.png')->unique()->values();

            foreach (['user_notification', 'doctor_notification', 'admin_notification'] as $table) {
                DB::table($table)->where(function ($q) use ($table, $appointments, $transactions, $prescriptions, $patientFiles) {
                    $q->whereIn('appointment_id', $appointments);
                    if ($table !== 'doctor_notification') $q->orWhereIn('txn_id', $transactions);
                    if ($table !== 'admin_notification') {
                        $q->orWhereIn('prescription_id', $prescriptions->pluck('id'))->orWhereIn('file_id', $patientFiles->pluck('id'));
                    }
                })->delete();
            }
            DB::table('prescription_item')->whereIn('prescription_id', $prescriptions->pluck('id'))->delete();
            DB::table('appointment_payments')->whereIn('invoice_id', $invoices)->orWhereIn('txn_id', $transactions)->delete();
            DB::table('appointments_invoice_item')->whereIn('invoice_id', $invoices)->delete();
            foreach (['appointment_cancellation_req', 'appointment_checkin', 'coupon_use', 'doctors_review'] as $table) {
                DB::table($table)->whereIn('appointment_id', $appointments)->delete();
            }
            foreach (['appointment_status_log', 'prescription', 'appointment_invoice', 'all_transaction'] as $table) $related($table)->delete();
            DB::table('patient_files')->where('patient_id', $patient->id)->delete();
            DB::table('patient_forms')->where('patient_id', $patient->id)->delete();
            DB::table('appointments')->whereIn('id', $appointments)->delete();
            DB::table('patients')->where('id', $patient->id)->delete();
            return $files;
        });

        // Files are removed only after the database transaction commits.
        $cleanupFailed = false;
        foreach ($files as $file) {
            try {
                // Preserve files still referenced by another patient or prescription.
                if (DB::table('patients')->where('image', $file)->exists()
                    || DB::table('patient_files')->where('file', $file)->exists()
                    || DB::table('prescription')->where('pdf_file', $file)->exists()) continue;
                if (str_contains($file, '..') || str_starts_with($file, '/') || str_contains($file, '://')) {
                    $cleanupFailed = true;
                    continue;
                }
                $disk = \Illuminate\Support\Facades\Storage::disk('public');
                if ($disk->exists($file) && !$disk->delete($file)) $cleanupFailed = true;
            } catch (\Throwable $error) {
                report($error);
                $cleanupFailed = true;
            }
        }
        return response()->json(['response' => 200, 'message' => $cleanupFailed
            ? 'Patient records deleted, but some uploaded files could not be removed. Please contact the administrator.'
            : 'Patient and related data deleted successfully.', 'cleanup_pending' => $cleanupFailed]);
    }

    //add new data
    function addData(Request $request){

        $validator = Validator::make(request()->all(), [
            'f_name' => 'required',
            'l_name' => 'required',
            'association_name' => 'nullable|string|max:150',
        ]);
        if ($validator->fails())
            return response(["response" => 400, "message" => $validator->errors()->first()], 400);

        try{

            $timeStamp= date("Y-m-d H:i:s");
            $dataModel=new PatientModel;

            $dataModel->f_name = $request->f_name ;
            $dataModel->l_name = $request->l_name ;
            $dataModel->association_name = $request->input('association_name');


            if(isset($request->isd_code)){ $dataModel->isd_code = $request->isd_code ;}
            if(isset($request->phone)){ $dataModel->phone = $request->phone;}
            if(isset($request->city)){ $dataModel->city = $request->city ;}
            if(isset($request->state)){ $dataModel->state = $request->state ;}
            if(isset($request->address)){ $dataModel->address = $request->address ;}
            if(isset($request->email)){ $dataModel->email = $request->email ;}
            if(isset($request->gender)){ $dataModel->gender = $request->gender ;}
            if(isset($request->dob)){ $dataModel->dob = $request->dob ;}
            if(isset($request->postal_code)){ $dataModel->postal_code = $request->postal_code ;}
            if(isset($request->notes)){ $dataModel->notes = $request->notes ;}
            if(isset($request->user_id)){ $dataModel->user_id = $request->user_id ;}

            if(isset($request->image)){

                $dataModel->image =  $request->hasFile('image') ? Helpers::uploadImage('patients/', $request->file('image')) : null;
            }


            $dataModel->created_at=$timeStamp;
            $dataModel->updated_at=$timeStamp;

            $qResponce = $dataModel->save();
            if($qResponce)
            {


                return Helpers::successWithIdResponse("successfully",$dataModel->id);}

            else
            {

                return Helpers::errorResponse("error");}

        }

        catch(\Exception $e){


            return Helpers::errorResponse("error");
        }
    }

    // Update data
    function updateData(Request $request){


        $validator = Validator::make(request()->all(), [
            'id' => 'required',
            'association_name' => 'nullable|string|max:150',
        ]);
        if ($validator->fails())
            return response(["response" => 400, "message" => $validator->errors()->first()], 400);
        try{
            $dataModel= PatientModel::where("id",$request->id)->first();

            if ($request->has('association_name')) {
                $dataModel->association_name = $request->input('association_name');
            }

            if(isset($request->f_name)){ $dataModel->f_name = $request->f_name ;}
            if(isset($request->l_name)){ $dataModel->l_name = $request->l_name ;}
            if(isset($request->gender)){ $dataModel->gender = $request->gender ;}
            if(isset($request->isd_code)){ $dataModel->isd_code = $request->isd_code ;}
            if(isset($request->phone)){ $dataModel->phone = $request->phone;}
            if(isset($request->city)){ $dataModel->city = $request->city ;}
            if(isset($request->state)){ $dataModel->state = $request->state ;}
            if(isset($request->address)){ $dataModel->address = $request->address ;}
            if(isset($request->email)){ $dataModel->email = $request->email ;}
            if(isset($request->gender)){ $dataModel->gender = $request->gender ;}
            if(isset($request->dob)){ $dataModel->dob = $request->dob ;}
            if(isset($request->postal_code)){ $dataModel->postal_code = $request->postal_code ;}
            if(isset($request->notes)){ $dataModel->notes = $request->notes ;}
            if(isset($request->user_id)){ $dataModel->user_id = $request->user_id ;}

            if(isset($request->image)){
                if($request->hasFile('image') ){

                    $oldImage = $dataModel->image;
                    $dataModel->image =  Helpers::uploadImage('patients/', $request->file('image'));
                    if(isset($oldImage)){
                        if($oldImage!="def.png"){
                            Helpers::deleteImage($oldImage);
                        }
                    }
                }
            }

            $timeStamp= date("Y-m-d H:i:s");

            $dataModel->updated_at=$timeStamp;
            $qResponce= $dataModel->save();
            if($qResponce)
            {

                return Helpers::successResponse("successfully");
            }

            else
            {

                return Helpers::errorResponse("error");
            }
        }


        catch(\Exception $e){
            return Helpers::errorResponse("error");
        }
    }


    // get data

    function getData()
    {

        $data = DB::table("patients")
            ->select('patients.*'
            )
            ->get();

        $response = [
            "response"=>200,
            'data'=>$data,
        ];

        return response($response, 200);
    }

    // get data by id

    function getDataById($id)
    {

        $data = DB::table("patients")
            ->select('patients.*')
            ->where('id','=',$id)
            ->first();

        $response = [
            "response"=>200,
            'data'=>$data,
        ];

        return response($response, 200);
    }

    function removeImage(Request $request){


        $validator = Validator::make(request()->all(), [
            'id' => 'required'
        ]);
        if ($validator->fails())
            return response (["response"=>400],400);
        try{
            $dataModel= PatientModel::where("id",$request->id)->first();


            $oldImage = $dataModel->image;
            if(isset($oldImage)){
                if($oldImage!="def.png"){
                    Helpers::deleteImage($oldImage);
                }

                $dataModel->image=null;
            }

            $timeStamp= date("Y-m-d H:i:s");
            $dataModel->updated_at=$timeStamp;

            $qResponce= $dataModel->save();
            if($qResponce)
                return Helpers::successResponse("successfully");

            else
                return Helpers::errorResponse("error");
        }


        catch(\Exception $e){

            return Helpers::errorResponse("error");
        }
    }

    function getDataByUID($id)
    {

        $data = DB::table("patients")
            ->select('patients.*'
            )->where("user_id","=",$id)
            ->get();

        $response = [
            "response"=>200,
            'data'=>$data,
        ];

        return response($response, 200);
    }

    public function getDataByDate(Request $request)
    {
        // Retrieve the start and end dates from the request
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');


        $validator = Validator::make(request()->all(), [

            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date'

        ]);

        if ($validator->fails())
            return response (["response"=>400],400);

        $startDate = Carbon::parse($startDate)->startOfDay()->toDateTimeString();
        $endDate = Carbon::parse($endDate)->endOfDay()->toDateTimeString();

        // Query the appointments table with the date range
        $data = DB::table("patients")
            ->select(
                'patients.*',
            )
            ->whereBetween('patients.created_at', [$startDate, $endDate])
            ->get();

        $response = [
            "response" => 200,
            'data' => $data,
        ];

        return response($response, 200);
    }
    public function getDataPeg(Request $request)
    {

        // Calculate the limit
        $start =$request->start;
        $end =$request->end;
        $limit = ($end - $start);

        // Define the base query

        $query = DB::table("patients")
            ->select('patients.*'  )
            ->orderBy('patients.created_at', 'DESC');

        if (!empty($request->start_date)) {
            $query->whereDate('patients.created_at', '>=', $request->start_date);
        }

        if (!empty($request->end_date)) {
            $query->whereDate('patients.created_at', '<=', $request->end_date);
        }

        if ($request->has('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where(DB::raw('CONCAT(patients.f_name, " ", patients.l_name)'), 'like', '%' . $search . '%')
                    ->orWhere('patients.id', 'like', '%' . $search . '%')
                    ->orWhere('patients.phone', 'like', '%' . $search . '%')
                    ->orWhere('patients.association_name', 'like', '%' . $search . '%')
                    ->orWhere('patients.city', 'like', '%' . $search . '%')
                    ->orWhere('patients.state', 'like', '%' . $search . '%')
                    ->orWhere('patients.address', 'like', '%' . $search . '%')
                    ->orWhere('patients.email', 'like', '%' . $search . '%')
                    ->orWhere('patients.gender', 'like', '%' . $search . '%')
                    ->orWhere('patients.dob', 'like', '%' . $search . '%');

            });
        }

        $total_record= $query->get()->count();
        $data = $query->skip($start)->take($limit)->get();


        $response = [
            "response" => 200,
            "total_record"=>$total_record,
            'data' => $data,
        ];

        return response()->json($response, 200);
    }
}
