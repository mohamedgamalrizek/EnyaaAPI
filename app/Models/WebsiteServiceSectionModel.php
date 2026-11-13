<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WebsiteServiceSectionModel extends Model
{
    use HasFactory;

    protected $table = 'website_service_sections';

    protected $fillable = [
        'title',
        'title_ar',
        'description',
        'description_ar',
        'youtube_video_url_1',
        'youtube_video_url_2',
    ];
}
