<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HeroSlide extends Model
{
    protected $fillable = [
        'greeting', 'title', 'text', 'primary_label', 'primary_url', 'secondary_label', 'secondary_url',
        'photo', 'photo_alt', 'sort_order', 'is_active',
    ];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }
}
