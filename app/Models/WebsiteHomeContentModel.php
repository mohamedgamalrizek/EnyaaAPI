<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WebsiteHomeContentModel extends Model
{
    use HasFactory;

    protected $table = 'website_home_contents';

    protected $fillable = [
        'hero_banner',
        'hero_title',
        'hero_description',
        'hero_sub_description',
        'hero_button_text',
        'hero_button_href',
        'features_title',
        'features_description',
        'cta_title',
        'cta_description',
        'cta_first_icon',
        'cta_first_title',
        'cta_second_icon',
        'cta_second_title',
        'cta_button_text',
        'cta_button_href',
    ];
}
