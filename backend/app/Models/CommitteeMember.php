<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CommitteeMember extends Model
{
    protected $fillable = [
        'name', 'role', 'photo', 'mobile', 'email', 'profession', 'address', 'bio', 'show_contact', 'is_active', 'sort_order',
    ];

    protected function casts(): array
    {
        return ['show_contact' => 'boolean', 'is_active' => 'boolean'];
    }
}
