<?php

namespace App\Http\Controllers\Api\V1;

use App\CentralLogics\Helpers;
use App\Http\Controllers\Controller;
use App\Models\WebsiteFaqModel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class WebsiteFaqController extends Controller
{
    public function getData()
    {
        return response([
            "response" => 200,
            "data" => WebsiteFaqModel::orderBy('sort_order')->orderBy('id')->get(),
        ], 200);
    }

    public function getPublicData()
    {
        return response([
            "response" => 200,
            "data" => WebsiteFaqModel::where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get(),
        ], 200);
    }

    public function addData(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'question' => 'required',
            'answer' => 'required',
        ]);

        if ($validator->fails()) {
            return response(["response" => 400], 400);
        }

        try {
            $dataModel = new WebsiteFaqModel;
            $dataModel->question = $request->question;
            $dataModel->answer = $request->answer;
            $dataModel->sort_order = $request->sort_order ?? 0;
            $dataModel->is_active = $request->has('is_active') ? filter_var($request->is_active, FILTER_VALIDATE_BOOLEAN) : true;
            $dataModel->save();

            return Helpers::successWithIdResponse("successfully", $dataModel->id);
        } catch (\Exception $e) {
            return Helpers::errorResponse("error");
        }
    }

    public function updateData(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'id' => 'required',
        ]);

        if ($validator->fails()) {
            return response(["response" => 400], 400);
        }

        try {
            $dataModel = WebsiteFaqModel::where('id', $request->id)->first();
            if (!$dataModel) {
                return Helpers::errorResponse("not found");
            }

            foreach (['question', 'answer', 'sort_order'] as $field) {
                if ($request->has($field)) {
                    $dataModel->{$field} = $request->{$field};
                }
            }
            if ($request->has('is_active')) {
                $dataModel->is_active = filter_var($request->is_active, FILTER_VALIDATE_BOOLEAN);
            }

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
            $dataModel = WebsiteFaqModel::where('id', $request->id)->first();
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
