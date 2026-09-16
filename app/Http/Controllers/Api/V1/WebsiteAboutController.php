<?php

namespace App\Http\Controllers\Api\V1;

use App\CentralLogics\Helpers;
use App\Http\Controllers\Controller;
use App\Models\WebsiteAboutContentModel;
use Illuminate\Http\Request;

class WebsiteAboutController extends Controller
{
    private function getContent()
    {
        $content = WebsiteAboutContentModel::first();

        if (!$content) {
            $content = new WebsiteAboutContentModel;
            $content->save();
        }

        return $content;
    }

    public function getData()
    {
        return response([
            "response" => 200,
            "data" => $this->getContent(),
        ], 200);
    }

    public function updateData(Request $request)
    {
        try {
            $dataModel = $this->getContent();
            $fields = [
                'description',
                'section_one_title',
                'section_one_description',
                'section_two_title',
                'section_two_description_one',
                'section_two_description_two',
                'section_two_description_three',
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

            foreach (['section_two_image_one', 'section_two_image_two', 'section_two_image_three'] as $field) {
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
}
