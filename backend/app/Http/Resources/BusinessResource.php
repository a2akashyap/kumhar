<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BusinessResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'owner' => $this->owner,
            'category' => $this->category,
            'description' => $this->description,
            'address' => $this->address,
            'phone' => $this->phone,
            'hours' => $this->hours,
            'verified' => $this->is_verified,
        ];
    }
}
