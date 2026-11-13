<?php
namespace App\Http\Controllers\Api\V1;

use App\CentralLogics\Helpers;
use App\Http\Controllers\Controller;
use App\Models\WebsiteContactSectionModel;
use Illuminate\Http\Request;

class WebsiteContactSectionController extends Controller
{
    public function getData()
    {
        return response(['response' => 200, 'data' => WebsiteContactSectionModel::first() ?: ['background_image' => null]], 200);
    }

    public function updateData(Request $request)
    {
        if (!$request->hasFile('background_image')) {
            return Helpers::errorResponse('background image is required');
        }
        try {
            $section = WebsiteContactSectionModel::first() ?: new WebsiteContactSectionModel;
            $oldImage = $section->background_image;
            $section->background_image = Helpers::uploadImage('website/contact/', $request->file('background_image'));
            $section->save();
            if ($oldImage) Helpers::deleteImage($oldImage);
            return Helpers::successResponse('successfully updated');
        } catch (\Exception $e) {
            return Helpers::errorResponse('error');
        }
    }

    public function removeImage()
    {
        try {
            $section = WebsiteContactSectionModel::first();
            if ($section && $section->background_image) {
                $oldImage = $section->background_image;
                $section->background_image = null;
                $section->save();
                Helpers::deleteImage($oldImage);
            }
            return Helpers::successResponse('successfully deleted');
        } catch (\Exception $e) {
            return Helpers::errorResponse('error');
        }
    }
}
