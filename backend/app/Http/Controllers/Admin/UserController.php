<?php

namespace App\Http\Controllers\Admin;

use App\Admin\UserGuard;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UserRequest;
use App\Models\ActivityLog;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('users.view');

        $query = User::query()->with(['role.permissions', 'member']);

        if ($term = trim((string) $request->query('q'))) {
            $like = '%' . addcslashes($term, '%_\\') . '%';
            $query->where(fn ($q) => $q->where('name', 'like', $like)->orWhere('mobile', 'like', $like)->orWhere('email', 'like', $like));
        }
        if ($role = $request->query('role')) {
            $query->whereHas('role', fn ($q) => $q->where('slug', $role));
        }
        if (in_array($request->query('status'), ['active', 'inactive'], true)) {
            $query->where('is_active', $request->query('status') === 'active');
        }

        $sorts = ['newest' => 'id', 'name' => 'name', 'last_login' => 'last_login_at'];
        $sort = array_key_exists($request->query('sort'), $sorts) ? $request->query('sort') : 'newest';
        $direction = $request->query('dir') === 'asc' ? 'asc' : 'desc';

        return view('admin.users.index', [
            'users' => $query->orderBy($sorts[$sort], $direction)->orderBy('id', $direction)->paginate(20)->withQueryString(),
            'roles' => Role::orderBy('name')->get(),
            'sort' => $sort,
            'direction' => $direction,
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('users.manage');

        return view('admin.users.form', ['user' => null, 'roles' => UserGuard::assignableRoles($request->user())]);
    }

    public function store(UserRequest $request): RedirectResponse
    {
        Gate::authorize('users.manage');

        $user = new User($request->safe()->only(['name', 'mobile', 'email', 'password']));
        $user->forceFill($request->safe()->only(['role_id', 'is_active']))->save();

        ActivityLog::record('user.created', "Created user {$user->name} ({$user->role->name})", $user);

        return redirect()->route('admin.users.show', $user)->with('success', "User {$user->name} was created.");
    }

    public function show(Request $request, User $user): View
    {
        Gate::authorize('users.view');

        return view('admin.users.show', [
            'user' => $user->load(['role', 'member.area']),
            'canManage' => UserGuard::canManage($request->user(), $user),
            'activity' => ActivityLog::where('user_id', $user->id)->latest('created_at')->limit(10)->get(),
            'events' => $user->events()->orderByDesc('event_date')->limit(10)->get(),
        ]);
    }

    public function edit(Request $request, User $user): View
    {
        $this->authorizeManage($request, $user);

        return view('admin.users.form', ['user' => $user, 'roles' => UserGuard::assignableRoles($request->user())]);
    }

    public function update(UserRequest $request, User $user): RedirectResponse
    {
        $this->authorizeManage($request, $user);

        $user->fill($request->safe()->only(['name', 'mobile', 'email']));
        if ($request->filled('password')) {
            $user->password = $request->validated('password');
        }
        $user->forceFill($request->safe()->only(['role_id', 'is_active']));

        $changes = array_keys(array_diff_key($user->getDirty(), array_flip(['updated_at', 'remember_token'])));
        $roleChanged = $user->isDirty('role_id');
        $passwordChanged = $user->isDirty('password');
        $deactivated = $user->isDirty('is_active') && ! $user->is_active;
        $user->save();

        // A new password, a new role or deactivation ends every session on the website.
        if ($passwordChanged || $roleChanged || $deactivated) {
            $user->tokens()->delete();
        }

        if ($changes) {
            $changes = array_map(fn ($c) => $c === 'password' ? 'password (reset)' : $c, $changes);
            ActivityLog::record($roleChanged ? 'user.role_changed' : 'user.updated',
                "Edited user {$user->name}" . ($roleChanged ? " — role is now {$user->fresh()->role->name}" : ''), $user, ['changed' => $changes]);
        }

        return redirect()->route('admin.users.show', $user)->with('success', $changes ? "User {$user->name} was updated." : 'No changes to save.');
    }

    public function toggleActive(Request $request, User $user): RedirectResponse
    {
        $this->authorizeManage($request, $user);

        if ($user->is_active && UserGuard::isLastSuperAdmin($user)) {
            return back()->with('error', 'This is the only active Super Admin and cannot be deactivated.');
        }

        $user->forceFill(['is_active' => ! $user->is_active])->save();
        if (! $user->is_active) {
            $user->tokens()->delete();
        }

        $verb = $user->is_active ? 'activated' : 'deactivated';
        ActivityLog::record("user.{$verb}", ucfirst($verb) . " user {$user->name}", $user);

        return back()->with('success', "{$user->name} was {$verb}." . ($user->is_active ? '' : ' They have been signed out everywhere.'));
    }

    private function authorizeManage(Request $request, User $user): void
    {
        Gate::authorize('users.manage');
        abort_unless(UserGuard::canManage($request->user(), $user), 403,
            $request->user()->is($user) ? 'Change your own details under "My account".' : 'Only a Super Admin can manage admin panel users.');
    }
}
