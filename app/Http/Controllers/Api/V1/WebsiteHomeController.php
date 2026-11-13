<?php

namespace App\Http\Controllers\Api\V1;

use App\CentralLogics\Helpers;
use App\Http\Controllers\Controller;
use App\Models\BlogModel;
use App\Models\WebsiteHomeContentModel;
use App\Models\WebsiteHomeFeatureModel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class WebsiteHomeController extends Controller
{
    private function language(Request $request)
    {
        return in_array($request->query('lang') ?: $request->query('language'), ['ar', 'arabic']) ? 'ar' : 'en';
    }

    private function localizedValue($item, $field, $lang)
    {
        $translatedField = $field . '_' . $lang;
        return $lang === 'ar' && !empty($item->{$translatedField}) ? $item->{$translatedField} : $item->{$field};
    }

    private function localizeItem($item, $lang, array $fields)
    {
        $hiddenFields = [];
        foreach ($fields as $field) {
            $item->{$field} = $this->localizedValue($item, $field, $lang);
            $hiddenFields[] = $field . '_ar';
        }

        $item->makeHidden($hiddenFields);

        return $item;
    }

    private function getContent()
    {
        $content = WebsiteHomeContentModel::first();

        if (!$content) {
            $content = new WebsiteHomeContentModel;
            $content->save();
        }

        return $content;
    }

    public function getData()
    {
        $response = [
            "response" => 200,
            "data" => [
                "content" => $this->getContent(),
                "features" => WebsiteHomeFeatureModel::orderBy('sort_order')->orderBy('id')->get(),
            ],
        ];

        return response($response, 200);
    }

    public function getPublicHome(Request $request)
    {
        $lang = $this->language($request);
        $latestBlogs = BlogModel::with('category')
            ->where('is_published', true)
            ->orderByRaw('COALESCE(published_at, created_at) DESC')
            ->limit(3)
            ->get()
            ->map(function ($blog) use ($lang) {
                $this->localizeItem($blog, $lang, ['title', 'description', 'content']);
                if ($blog->category) {
                    $this->localizeItem($blog->category, $lang, ['name']);
                }
                return $blog;
            });

        $content = $this->localizeItem($this->getContent(), $lang, [
            'hero_title',
            'hero_description',
            'hero_sub_description',
            'hero_button_text',
            'features_title',
            'features_description',
            'cta_title',
            'cta_description',
            'cta_first_title',
            'cta_second_title',
            'cta_button_text',
        ]);

        $response = [
            "response" => 200,
            "data" => [
                "content" => $content,
                "features" => WebsiteHomeFeatureModel::where('is_active', true)
                    ->orderBy('sort_order')
                    ->orderBy('id')
                    ->limit(6)
                    ->get()
                    ->map(fn ($feature) => $this->localizeItem($feature, $lang, ['title', 'description'])),
                "latest_blogs" => $latestBlogs,
            ],
        ];

        return response($response, 200);
    }

    public function updateData(Request $request)
    {
        try {
            $dataModel = $this->getContent();
            $fields = [
                'hero_title',
                'hero_title_ar',
                'hero_description',
                'hero_description_ar',
                'hero_sub_description',
                'hero_sub_description_ar',
                'hero_button_text',
                'hero_button_text_ar',
                'hero_button_href',
                'features_title',
                'features_title_ar',
                'features_description',
                'features_description_ar',
                'cta_title',
                'cta_title_ar',
                'cta_description',
                'cta_description_ar',
                'cta_first_icon',
                'cta_first_title',
                'cta_first_title_ar',
                'cta_second_icon',
                'cta_second_title',
                'cta_second_title_ar',
                'cta_button_text',
                'cta_button_text_ar',
                'cta_button_href',
            ];

            foreach ($fields as $field) {
                if ($request->has($field)) {
                    $dataModel->{$field} = $request->{$field};
                }
            }

            foreach (['hero_banner', 'hero_banner_2', 'hero_banner_3', 'review_image_1', 'review_image_2', 'review_image_3', 'review_image_4', 'review_image_5', 'review_image_6'] as $field) {
                if ($request->hasFile($field)) {
                    if ($dataModel->{$field}) {
                        Helpers::deleteImage($dataModel->{$field});
                    }
                    $dataModel->{$field} = Helpers::uploadImage('website/home/', $request->file($field));
                }
            }

            $dataModel->save();

            return Helpers::successResponse("successfully updated");
        } catch (\Exception $e) {
            return Helpers::errorResponse("error");
        }
    }

    public function removeHeroBanner(Request $request)
    {
        $field = $request->input('field', 'hero_banner');
        if (!in_array($field, ['hero_banner', 'hero_banner_2', 'hero_banner_3'], true)) {
            return Helpers::errorResponse("invalid banner field");
        }

        try {
            $dataModel = $this->getContent();
            if ($dataModel->{$field}) {
                Helpers::deleteImage($dataModel->{$field});
                $dataModel->{$field} = null;
                $dataModel->save();
            }

            return Helpers::successResponse("successfully");
        } catch (\Exception $e) {
            return Helpers::errorResponse("error");
        }
    }

    public function removeReviewImage(Request $request)
    {
        $field = $request->input('field');
        if (!in_array($field, ['review_image_1', 'review_image_2', 'review_image_3', 'review_image_4', 'review_image_5', 'review_image_6'], true)) {
            return Helpers::errorResponse("invalid review image field");
        }

        try {
            $dataModel = $this->getContent();
            if ($dataModel->{$field}) {
                Helpers::deleteImage($dataModel->{$field});
                $dataModel->{$field} = null;
                $dataModel->save();
            }

            return Helpers::successResponse("successfully");
        } catch (\Exception $e) {
            return Helpers::errorResponse("error");
        }
    }

    public function addFeature(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'title' => 'required_without:title_ar',
            'title_ar' => 'required_without:title',
        ]);

        if ($validator->fails()) {
            return response(["response" => 400], 400);
        }

        try {
            $dataModel = new WebsiteHomeFeatureModel;
            $dataModel->icon = $request->icon;
            $dataModel->title = $request->title ?: $request->title_ar;
            $dataModel->title_ar = $request->title_ar;
            $dataModel->description = $request->description ?: $request->description_ar;
            $dataModel->description_ar = $request->description_ar;
            $dataModel->sort_order = $request->sort_order ?? 0;
            $dataModel->is_active = $request->has('is_active') ? filter_var($request->is_active, FILTER_VALIDATE_BOOLEAN) : true;
            $dataModel->save();

            return Helpers::successWithIdResponse("successfully", $dataModel->id);
        } catch (\Exception $e) {
            return Helpers::errorResponse("error");
        }
    }

    public function updateFeature(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'id' => 'required',
        ]);

        if ($validator->fails()) {
            return response(["response" => 400], 400);
        }

        try {
            $dataModel = WebsiteHomeFeatureModel::where('id', $request->id)->first();

            if (!$dataModel) {
                return Helpers::errorResponse("not found");
            }

            foreach (['icon', 'title', 'title_ar', 'description', 'description_ar', 'sort_order'] as $field) {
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

    public function deleteFeature(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'id' => 'required',
        ]);

        if ($validator->fails()) {
            return response(["response" => 400], 400);
        }

        try {
            $dataModel = WebsiteHomeFeatureModel::where('id', $request->id)->first();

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
