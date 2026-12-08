<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NewsItem extends Model
{
    protected $fillable = ['title', 'summary', 'photo', 'photo_label', 'photo_alt', 'published_on'];

    protected function casts(): array
    {
        return ['published_on' => 'date:Y-m-d'];
    }
}
