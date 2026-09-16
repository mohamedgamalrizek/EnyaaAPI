<?php

namespace App\Http\Controllers\Api\V1;

use App\CentralLogics\Helpers;
use App\Http\Controllers\Controller;
use App\Models\BlogModel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class BlogController extends Controller
{
    private function slug($title, $ignoreId = null)
    {
        $baseSlug = Str::slug($title) ?: 'blog-' . uniqid();
        $slug = $baseSlug;
        $counter = 1;

        while (BlogModel::where('slug', $slug)->when($ignoreId, function ($query) use ($ignoreId) {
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
            "data" => BlogModel::with('category')->orderBy('created_at', 'DESC')->get(),
        ], 200);
    }

    public function getDataById($id)
    {
        return response([
            "response" => 200,
            "data" => BlogModel::with('category')->where('id', $id)->first(),
        ], 200);
    }

    public function getPublicBlogs(Request $request)
    {
        $query = BlogModel::with('category')
            ->where('is_published', true)
            ->orderByRaw('COALESCE(published_at, created_at) DESC');

        if ($request->category_slug) {
            $query->whereHas('category', function ($categoryQuery) use ($request) {
                $categoryQuery->where('slug', $request->category_slug);
            });
        }

        return response([
            "response" => 200,
            "data" => $query->paginate($request->per_page ?? 10),
        ], 200);
    }

    public function getPublicBlogBySlug($slug)
    {
        return response([
            "response" => 200,
            "data" => BlogModel::with('category')
                ->where('slug', $slug)
                ->where('is_published', true)
                ->first(),
        ], 200);
    }

    public function addData(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'title' => 'required',
        ]);

        if ($validator->fails()) {
            return response(["response" => 400], 400);
        }

        try {
            $dataModel = new BlogModel;
            $dataModel->blog_category_id = $request->blog_category_id;
            $dataModel->title = $request->title;
            $dataModel->slug = $request->slug ? $this->slug($request->slug) : $this->slug($request->title);
            $dataModel->description = $request->description;
            $dataModel->content = $request->content;
            $dataModel->is_published = $request->has('is_published') ? filter_var($request->is_published, FILTER_VALIDATE_BOOLEAN) : true;
            $dataModel->published_at = $request->published_at ?: date("Y-m-d H:i:s");

            if ($request->hasFile('image')) {
                $dataModel->image = Helpers::uploadImage('website/blogs/', $request->file('image'));
            }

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
            $dataModel = BlogModel::where('id', $request->id)->first();
            if (!$dataModel) {
                return Helpers::errorResponse("not found");
            }

            foreach (['blog_category_id', 'title', 'description', 'content', 'published_at'] as $field) {
                if ($request->has($field)) {
                    $dataModel->{$field} = $request->{$field};
                }
            }
            if ($request->has('slug')) {
                $dataModel->slug = $this->slug($request->slug ?: $dataModel->title, $dataModel->id);
            }
            if ($request->has('is_published')) {
                $dataModel->is_published = filter_var($request->is_published, FILTER_VALIDATE_BOOLEAN);
            }

            if ($request->hasFile('image')) {
                if ($dataModel->image) {
                    Helpers::deleteImage($dataModel->image);
                }
                $dataModel->image = Helpers::uploadImage('website/blogs/', $request->file('image'));
            }

            $dataModel->save();

            return Helpers::successResponse("successfully updated");
        } catch (\Exception $e) {
            return Helpers::errorResponse("error");
        }
    }

    public function removeImage(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'id' => 'required',
        ]);

        if ($validator->fails()) {
            return response(["response" => 400], 400);
        }

        try {
            $dataModel = BlogModel::where('id', $request->id)->first();
            if (!$dataModel) {
                return Helpers::errorResponse("not found");
            }

            if ($dataModel->image) {
                Helpers::deleteImage($dataModel->image);
                $dataModel->image = null;
                $dataModel->save();
            }

            return Helpers::successResponse("successfully");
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
            $dataModel = BlogModel::where('id', $request->id)->first();
            if (!$dataModel) {
                return Helpers::errorResponse("not found");
            }

            if ($dataModel->image) {
                Helpers::deleteImage($dataModel->image);
            }
            $dataModel->delete();

            return Helpers::successResponse("successfully deleted");
        } catch (\Exception $e) {
            return Helpers::errorResponse("error");
        }
    }
}
