<?php

namespace App\Http\Controllers\Api\V1;

use App\CentralLogics\Helpers;
use App\Http\Controllers\Controller;
use App\Models\WebsiteContactMessageModel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class WebsiteContactMessageController extends Controller
{
    public function addData(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'first_name' => 'required',
            'last_name' => 'required',
            'country_code' => 'required',
            'phone' => 'required',
            'date' => 'required',
            'message' => 'required',
        ]);

        if ($validator->fails()) {
            return response(["response" => 400], 400);
        }

        try {
            $dataModel = new WebsiteContactMessageModel;
            $dataModel->first_name = $request->first_name;
            $dataModel->last_name = $request->last_name;
            $dataModel->country_code = $request->country_code;
            $dataModel->date = $request->date;
            $dataModel->name = trim($request->first_name . ' ' . $request->last_name);
            $dataModel->email = $request->email ?? '';
            $dataModel->phone = $request->phone;
            $dataModel->subject = $request->subject;
            $dataModel->message = $request->message;
            $dataModel->status = 'new';
            $dataModel->save();

            return Helpers::successWithIdResponse("successfully", $dataModel->id);
        } catch (\Exception $e) {
            return Helpers::errorResponse("error");
        }
    }

    public function getData()
    {
        return response([
            "response" => 200,
            "data" => WebsiteContactMessageModel::orderBy('created_at', 'DESC')->get(),
        ], 200);
    }

    public function getDataById($id)
    {
        return response([
            "response" => 200,
            "data" => WebsiteContactMessageModel::where('id', $id)->first(),
        ], 200);
    }

    public function updateStatus(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'id' => 'required',
            'status' => 'required',
        ]);

        if ($validator->fails()) {
            return response(["response" => 400], 400);
        }

        try {
            $dataModel = WebsiteContactMessageModel::where('id', $request->id)->first();
            if (!$dataModel) {
                return Helpers::errorResponse("not found");
            }

            $dataModel->status = $request->status;
            $dataModel->save();

            return Helpers::successResponse("successfully updated");
        } catch (\Exception $e) {
            return Helpers::errorResponse("error");
        }
    }

    public function deleteData(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'id' => 'required',
        ]);

        if ($validator->fails()) {
            return response(["response" => 400], 400);
        }

        try {
            $dataModel = WebsiteContactMessageModel::where('id', $request->id)->first();
            if (!$dataModel) {
                return Helpers::errorResponse("not found");
            }

            $dataModel->delete();

            return Helpers::successResponse("successfully deleted");
        } catch (\Exception $e) {
            return Helpers::errorResponse("error");
        }
    }
}
