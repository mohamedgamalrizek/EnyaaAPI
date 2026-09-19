<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BlogCategoryModel extends Model
{
    use HasFactory;

    protected $table = 'blog_categories';

    protected $fillable = [
        'name',
        'name_ar',
        'slug',
        'is_active',
    ];

    public function blogs()
    {
        return $this->hasMany(BlogModel::class, 'blog_category_id');
    }
}
