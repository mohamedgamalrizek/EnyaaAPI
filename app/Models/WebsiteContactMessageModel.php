<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WebsiteContactMessageModel extends Model
{
    use HasFactory;

    protected $table = 'website_contact_messages';

    protected $fillable = [
        'first_name',
        'last_name',
        'name',
        'email',
        'country_code',
        'phone',
        'date',
        'subject',
        'message',
        'status',
    ];
}
