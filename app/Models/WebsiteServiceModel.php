<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WebsiteServiceModel extends Model
{
    use HasFactory;

    protected $table = 'website_services';

    protected $fillable = [
        'image',
        'title',
        'title_ar',
        'slug',
        'small_description',
        'small_description_ar',
        'description',
        'description_ar',
        'sort_order',
        'is_active',
    ];
}
