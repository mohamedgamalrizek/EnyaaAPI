<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WebsiteAboutContentModel extends Model
{
    use HasFactory;

    protected $table = 'website_about_contents';

    protected $casts = [
        'section_one_images' => 'array',
    ];
}
