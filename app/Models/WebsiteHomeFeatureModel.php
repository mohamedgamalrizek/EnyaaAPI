<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WebsiteHomeFeatureModel extends Model
{
    use HasFactory;

    protected $table = 'website_home_features';

    protected $fillable = [
        'icon',
        'title',
        'title_ar',
        'description',
        'description_ar',
        'sort_order',
        'is_active',
    ];
}
