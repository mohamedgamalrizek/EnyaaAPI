<?php

namespace App\Http\Controllers\Api\V1;

use App\CentralLogics\Helpers;
use App\Http\Controllers\Controller;
use App\Models\WebsiteServiceModel;
use App\Models\WebsiteServiceSectionModel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class WebsiteServiceController extends Controller
{
    private function language(Request $request)
    {
        return in_array($request->query('lang') ?: $request->query('language'), ['ar', 'arabic']) ? 'ar' : 'en';
    }

    private function localizeItem($item, $lang, array $fields)
    {
        $hiddenFields = [];
        foreach ($fields as $field) {
            $translatedField = $field . '_' . $lang;
            if ($lang === 'ar' && !empty($item->{$translatedField})) {
                $item->{$field} = $item->{$translatedField};
            }
            $hiddenFields[] = $field . '_ar';
        }

        $item->makeHidden($hiddenFields);

        return $item;
    }

    private function getSection()
    {
        $section = WebsiteServiceSectionModel::first();

        if (!$section) {
            $section = new WebsiteServiceSectionModel;
            $section->save();
        }

        return $section;
    }

    private function slug($title, $ignoreId = null)
    {
        $baseSlug = Str::slug($title) ?: 'service-' . uniqid();
        $slug = $baseSlug;
        $counter = 1;

        while (WebsiteServiceModel::where('slug', $slug)->when($ignoreId, function ($query) use ($ignoreId) {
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
            "data" => [
                "section" => $this->getSection(),
                "services" => WebsiteServiceModel::orderBy('sort_order')->orderBy('id')->get(),
            ],
        ], 200);
    }

    public function getPublicServices(Request $request)
    {
        $lang = $this->language($request);
        $section = $this->localizeItem($this->getSection(), $lang, ['title', 'description']);
        $services = WebsiteServiceModel::where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(fn ($service) => $this->localizeItem($service, $lang, ['title', 'small_description', 'description']));

        return response([
            "response" => 200,
            "data" => [
                "section" => $section,
                "services" => $services,
            ],
        ], 200);
    }

    public function getPublicServiceBySlug(Request $request, $slug)
    {
        $service = WebsiteServiceModel::where('slug', $slug)
            ->where('is_active', true)
            ->first();

        if ($service) {
            $service = $this->localizeItem($service, $this->language($request), ['title', 'small_description', 'description']);
        }

        return response([
            "response" => 200,
            "data" => $service,
        ], 200);
    }

    public function updateSection(Request $request)
    {
        foreach (['youtube_video_url_1', 'youtube_video_url_2'] as $field) {
            $url = $request->input($field);
            if ($url !== null && $url !== '') {
                $host = strtolower((string) parse_url($url, PHP_URL_HOST));
                $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
                if (!filter_var($url, FILTER_VALIDATE_URL) || !in_array($scheme, ['http', 'https'], true)
                    || !preg_match('/^(?:youtu\.be|(?:[a-z0-9-]+\.)*youtube(?:-nocookie)?\.com)$/', $host)) {
                    return Helpers::errorResponse('يرجى إدخال رابط يوتيوب صحيح');
                }
            }
        }

        try {
            $section = $this->getSection();
            foreach (['title', 'title_ar', 'description', 'description_ar', 'youtube_video_url_1', 'youtube_video_url_2'] as $field) {
                if ($request->has($field)) {
                    $section->{$field} = $request->{$field};
                }
            }
            $section->save();

            return Helpers::successResponse("successfully updated");
        } catch (\Exception $e) {
            return Helpers::errorResponse("error");
        }
    }

    public function addData(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'title' => 'required_without:title_ar',
            'title_ar' => 'required_without:title',
        ]);

        if ($validator->fails()) {
            return response(["response" => 400], 400);
        }

        try {
            $service = new WebsiteServiceModel;
            $service->title = $request->title ?: $request->title_ar;
            $service->title_ar = $request->title_ar;
            $service->slug = $request->slug ? $this->slug($request->slug) : $this->slug($service->title);
            $service->small_description = $request->small_description ?: $request->small_description_ar;
            $service->small_description_ar = $request->small_description_ar;
            $service->description = $request->description ?: $request->description_ar;
            $service->description_ar = $request->description_ar;
            $service->sort_order = $request->sort_order ?? 0;
            $service->is_active = $request->has('is_active') ? filter_var($request->is_active, FILTER_VALIDATE_BOOLEAN) : true;

            if ($request->hasFile('image')) {
                $service->image = Helpers::uploadImage('website/services/', $request->file('image'));
            }

            $service->save();

            return Helpers::successWithIdResponse("successfully", $service->id);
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
            $service = WebsiteServiceModel::where('id', $request->id)->first();
            if (!$service) {
                return Helpers::errorResponse("not found");
            }

            foreach (['title', 'title_ar', 'small_description', 'small_description_ar', 'description', 'description_ar', 'sort_order'] as $field) {
                if ($request->has($field)) {
                    $service->{$field} = $request->{$field};
                }
            }

            if ($request->has('slug')) {
                $service->slug = $this->slug($request->slug ?: $service->title, $service->id);
            }
            if ($request->has('is_active')) {
                $service->is_active = filter_var($request->is_active, FILTER_VALIDATE_BOOLEAN);
            }
            if ($request->hasFile('image')) {
                if ($service->image) {
                    Helpers::deleteImage($service->image);
                }
                $service->image = Helpers::uploadImage('website/services/', $request->file('image'));
            }

            $service->save();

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
            $service = WebsiteServiceModel::where('id', $request->id)->first();
            if (!$service) {
                return Helpers::errorResponse("not found");
            }

            if ($service->image) {
                Helpers::deleteImage($service->image);
            }
            $service->delete();

            return Helpers::successResponse("successfully deleted");
        } catch (\Exception $e) {
            return Helpers::errorResponse("error");
        }
    }
}
