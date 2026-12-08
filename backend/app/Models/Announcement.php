<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Announcement extends Model
{
    protected $fillable = ['label', 'tone', 'title', 'published_on'];

    protected function casts(): array
    {
        return ['published_on' => 'date:Y-m-d'];
    }
}
