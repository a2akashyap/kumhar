<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/** The signed-in admin's own name, email and password. Role and status are deliberately not editable here. */
class AccountController extends Controller
{
    public function edit(Request $request): View
    {
        return view('admin.account', ['user' => $request->user()->load('role')]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', Rule::unique('users', 'email')->ignore($user->id)],
            'current_password' => ['required', 'current_password'],
            'password' => ['nullable', 'confirmed', Password::min(8)->letters()->numbers()],
        ], ['current_password.current_password' => 'Your current password is not correct.']);

        $user->fill(['name' => $data['name'], 'email' => $data['email']]);
        if (! empty($data['password'])) {
            $user->password = $data['password'];
        }
        $changes = array_keys(array_diff_key($user->getDirty(), array_flip(['updated_at'])));
        $user->save();

        if (in_array('password', $changes, true)) {
            // Sign out other browsers and revoke website tokens after a password change.
            Auth::guard('web')->logoutOtherDevices($data['password']);
            $user->tokens()->delete();
        }
        if ($changes) {
            ActivityLog::record('account.updated', "{$user->name} updated their own account", $user, ['changed' => $changes]);
        }

        return redirect()->route('admin.account.edit')->with('success', $changes ? 'Your account was updated.' : 'No changes to save.');
    }
}
