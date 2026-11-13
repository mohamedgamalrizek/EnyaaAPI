<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WebsiteHomeContentModel extends Model
{
    use HasFactory;

    protected $table = 'website_home_contents';

    protected $fillable = [
        'review_image_1', 'review_image_2', 'review_image_3', 'review_image_4', 'review_image_5', 'review_image_6',
        'hero_banner',
        'hero_banner_2',
        'hero_banner_3',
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
}
