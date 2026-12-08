<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateProfileRequest;
use App\Http\Resources\ProfileResource;
use App\Models\Member;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProfileController extends Controller
{
    public function show(Request $request): ProfileResource
    {
        return new ProfileResource($request->user()->load('member.area'));
    }

    public function update(UpdateProfileRequest $request): ProfileResource
    {
        $user = $request->user();
        $data = $request->validated();

        DB::transaction(function () use ($user, $data) {
            $user->update(['name' => $data['name'], 'mobile' => $data['mobile']]);

            $family = Member::parseFamily($data['family'] ?? null);
            $user->member()->update([
                'name' => $data['name'],
                'family' => $family,
                'family_size' => 1 + count($family),
                'is_visible' => $data['visible'],
            ]);
        });

        return new ProfileResource($user->fresh()->load('member.area'));
    }
}
