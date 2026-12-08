<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Event extends Model
{
    protected $fillable = ['title', 'photo', 'event_date', 'event_time', 'venue', 'category', 'description'];

    protected function casts(): array
    {
        return ['event_date' => 'date:Y-m-d'];
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(EventRegistration::class);
    }
}
