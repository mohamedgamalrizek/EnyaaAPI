<?php

namespace App\Http\Controllers\Api\V1;

use App\CentralLogics\Helpers;
use App\Http\Controllers\Controller;
use App\Models\BlogCategoryModel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class BlogCategoryController extends Controller
{
    private function slug($name, $ignoreId = null)
    {
        $baseSlug = Str::slug($name) ?: 'category-' . uniqid();
        $slug = $baseSlug;
        $counter = 1;

        while (BlogCategoryModel::where('slug', $slug)->when($ignoreId, function ($query) use ($ignoreId) {
            return $query->where('id', '!=', $ignoreId);
        })->exists()) {
            $slug = $baseSlug . '-' . $counter;
            $counter++;
        }

        return $slug;
    }

    public function getData()
    {
        return response([
            "response" => 200,
            "data" => BlogCategoryModel::orderBy('created_at', 'DESC')->get(),
        ], 200);
    }

    public function getDataById($id)
    {
        return response([
            "response" => 200,
            "data" => BlogCategoryModel::where('id', $id)->first(),
        ], 200);
    }

    public function addData(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required',
        ]);

        if ($validator->fails()) {
            return response(["response" => 400], 400);
        }

        try {
            $dataModel = new BlogCategoryModel;
            $dataModel->name = $request->name;
            $dataModel->slug = $request->slug ? $this->slug($request->slug) : $this->slug($request->name);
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
            $dataModel = BlogCategoryModel::where('id', $request->id)->first();
            if (!$dataModel) {
                return Helpers::errorResponse("not found");
            }

            if ($request->has('name')) {
                $dataModel->name = $request->name;
            }
            if ($request->has('slug')) {
                $dataModel->slug = $this->slug($request->slug ?: $dataModel->name, $dataModel->id);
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
            $dataModel = BlogCategoryModel::where('id', $request->id)->first();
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
