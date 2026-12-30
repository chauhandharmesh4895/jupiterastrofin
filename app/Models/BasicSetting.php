<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'favicon',
    'logo',
    'dark_logo',
    'small_logo',
    'website_title',
    'website_short_title',
    'tag',
    'keyword',
    'description',
    'email_address',
    'country_code',
    'contact_number',
    'address',
    'footer_content',
    'facebook_url',
    'instagram_url',
    'youtube_url',
    'twitter_url',
    'linkedin_url',
    'reddit_url',
    'pinterest_url',
])]
class BasicSetting extends Model
{
    //
}
