<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Http\Resources\ProfileResource;
use App\Models\ActivityLog;
use App\Models\Area;
use App\Models\Member;
use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function register(RegisterRequest $request): JsonResponse
    {
        if (! Setting::read('registrations_open')) {
            return response()->json(['message' => 'New registrations are closed at the moment. Please contact the samaj office.'], 403);
        }

        $data = $request->validated();

        $user = DB::transaction(function () use ($data) {
            $user = User::create([
                'name' => $data['name'],
                'mobile' => $data['mobile'],
                'email' => $data['email'] ?? null,
                'password' => $data['password'],
            ]);
            // Public sign-ups always get the plain Member role; only the admin panel can change it.
            $user->forceFill(['role_id' => Role::member()?->id, 'is_active' => true])->save();

            $family = Member::parseFamily($data['family'] ?? null);

            $user->member()->create([
                'name' => $data['name'],
                'area_id' => isset($data['area']) ? Area::where('name', $data['area'])->value('id') : null,
                'profession' => $data['profession'] ?? null,
                'profession_group' => 'Other',
                'plan' => $data['plan'],
                'family_size' => 1 + count($family),
                'member_since' => (int) now()->format('Y'),
                'family' => $family,
                'is_verified' => false,
                'is_visible' => true,
            ]);

            return $user;
        });

        ActivityLog::record('member.registered', "{$user->name} registered on the website", $user, [], $user);

        return response()->json([
            'token' => $user->createToken('web')->plainTextToken,
            'user' => new ProfileResource($user->load('member.area')),
        ], 201);
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $user = User::where('mobile', $request->validated('mobile'))->first();

        if (! $user || ! Hash::check($request->validated('password'), $user->password)) {
            throw ValidationException::withMessages(['mobile' => 'Mobile number or password is incorrect.']);
        }
        if (! $user->is_active) {
            throw ValidationException::withMessages(['mobile' => 'This account has been deactivated. Please contact the samaj office.']);
        }

        $user->forceFill(['last_login_at' => now()])->save();

        return response()->json([
            'token' => $user->createToken('web')->plainTextToken,
            'user' => new ProfileResource($user->load('member.area')),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Logged out.']);
    }
}
