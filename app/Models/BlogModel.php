<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BlogModel extends Model
{
    use HasFactory;

    protected $table = 'blogs';

    protected $fillable = [
        'blog_category_id',
        'title',
        'title_ar',
        'slug',
        'description',
        'description_ar',
        'content',
        'content_ar',
        'image',
        'is_published',
        'published_at',
    ];

    public function category()
    {
        return $this->belongsTo(BlogCategoryModel::class, 'blog_category_id');
    }
}
