<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Per-page title, SEO description and page banner text for each route of the website. */
class Page extends Model
{
    protected $fillable = ['slug', 'name', 'meta_title', 'meta_description', 'heading', 'heading_hi', 'intro'];
}
