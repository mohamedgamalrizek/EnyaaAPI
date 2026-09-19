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

    private function language(Request $request)
    {
        return in_array($request->query('lang') ?: $request->query('language'), ['ar', 'arabic']) ? 'ar' : 'en';
    }

    private function localizeItem($item, $lang)
    {
        if ($lang === 'ar' && !empty($item->name_ar)) {
            $item->name = $item->name_ar;
        }

        $item->makeHidden(['name_ar']);

        return $item;
    }

    public function getData(Request $request)
    {
        $data = BlogCategoryModel::orderBy('created_at', 'DESC')->get();
        if ($request->query('lang')) {
            $data = $data->map(fn ($category) => $this->localizeItem($category, $this->language($request)));
        }

        return response([
            "response" => 200,
            "data" => $data,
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
            'name' => 'required_without:name_ar',
            'name_ar' => 'required_without:name',
        ]);

        if ($validator->fails()) {
            return response(["response" => 400], 400);
        }

        try {
            $dataModel = new BlogCategoryModel;
            $dataModel->name = $request->name ?: $request->name_ar;
            $dataModel->name_ar = $request->name_ar;
            $dataModel->slug = $request->slug ? $this->slug($request->slug) : $this->slug($dataModel->name);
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
            if ($request->has('name_ar')) {
                $dataModel->name_ar = $request->name_ar;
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
