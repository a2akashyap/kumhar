<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** The signed-in user's own profile (a User with its Member). */
class ProfileResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'name' => $this->name,
            'mobile' => $this->mobile,
            'email' => $this->email,
            'area' => $this->member?->area?->name,
            'profession' => $this->member?->profession,
            'plan' => $this->member?->plan,
            'family' => implode("\n", $this->member?->family ?? []),
            'visible' => (bool) $this->member?->is_visible,
            'verified' => (bool) $this->member?->is_verified,
        ];
    }
}
