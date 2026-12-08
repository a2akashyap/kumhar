<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EventResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'photo' => $this->photo,
            'title' => $this->title,
            'date' => $this->event_date->format('Y-m-d'),
            'time' => $this->event_time,
            'venue' => $this->venue,
            'category' => $this->category,
            'description' => $this->description,
        ];
    }
}
