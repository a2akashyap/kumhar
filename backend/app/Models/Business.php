<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Business extends Model
{
    protected $fillable = ['name', 'owner', 'category', 'description', 'address', 'phone', 'hours', 'is_verified'];

    protected function casts(): array
    {
        return ['is_verified' => 'boolean'];
    }
}
