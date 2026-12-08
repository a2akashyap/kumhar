<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MemberResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'profession' => $this->profession,
            'group' => $this->profession_group,
            'area' => $this->area?->name,
            'familySize' => $this->family_size,
            'since' => $this->member_since,
            'family' => $this->family ?? [],
        ];
    }
}
