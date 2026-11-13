<?php

namespace App\Http\Controllers\Api\V1;

use App\CentralLogics\Helpers;
use App\Http\Controllers\Controller;
use App\Models\WebsiteAboutContentModel;
use Illuminate\Http\Request;

class WebsiteAboutController extends Controller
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

    private function getContent()
    {
        $content = WebsiteAboutContentModel::first();

        if (!$content) {
            $content = new WebsiteAboutContentModel;
            $content->save();
        }

        return $content;
    }

    public function getData(Request $request)
    {
        $content = $this->getContent();
        if ($request->query('lang')) {
            $content = $this->localizeItem($content, $this->language($request), [
                'description',
                'section_one_title',
                'section_one_description',
                'section_two_title',
                'section_two_description_one',
                'section_two_description_two',
                'section_two_description_three',
            ]);
        }

        return response([
            "response" => 200,
            "data" => $content,
        ], 200);
    }

    public function updateData(Request $request)
    {
        try {
            $dataModel = $this->getContent();
            $fields = [
                'description',
                'description_ar',
                'section_one_title',
                'section_one_title_ar',
                'section_one_description',
                'section_one_description_ar',
                'section_two_title',
                'section_two_title_ar',
                'section_two_description_one',
                'section_two_description_one_ar',
                'section_two_description_two',
                'section_two_description_two_ar',
                'section_two_description_three',
                'section_two_description_three_ar',
            ];

            foreach ($fields as $field) {
                if ($request->has($field)) {
                    $dataModel->{$field} = $request->{$field};
                }
            }

            if ($request->hasFile('section_one_images')) {
                foreach (($dataModel->section_one_images ?: []) as $image) {
                    Helpers::deleteImage($image);
                }

                $images = [];
                foreach ($request->file('section_one_images') as $image) {
                    $images[] = Helpers::uploadImage('website/about/', $image);
                }
                $dataModel->section_one_images = $images;
            }

            foreach (['description_background_image', 'section_two_image_one', 'section_two_image_two', 'section_two_image_three'] as $field) {
                if ($request->hasFile($field)) {
                    if ($dataModel->{$field}) {
                        Helpers::deleteImage($dataModel->{$field});
                    }
                    $dataModel->{$field} = Helpers::uploadImage('website/about/', $request->file($field));
                }
            }

            $dataModel->save();

            return Helpers::successResponse("successfully updated");
        } catch (\Exception $e) {
            return Helpers::errorResponse("error");
        }
    }
    public function removeBackground()
    {
        try {
            $dataModel = $this->getContent();
            if ($dataModel->description_background_image) {
                Helpers::deleteImage($dataModel->description_background_image);
                $dataModel->description_background_image = null;
                $dataModel->save();
            }

            return Helpers::successResponse("successfully");
        } catch (\Exception $e) {
            return Helpers::errorResponse("error");
        }
    }

}
