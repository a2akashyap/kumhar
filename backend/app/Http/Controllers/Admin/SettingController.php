<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function edit(): View
    {
        Gate::authorize('settings.manage');

        return view('admin.settings', [
            'groups' => collect(Setting::SCHEMA)->map(fn ($s, $key) => ['key' => $key, 'label' => $s[0], 'group' => $s[1], 'type' => $s[2]])->groupBy('group'),
            'values' => Setting::values(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        Gate::authorize('settings.manage');

        foreach (Setting::SCHEMA as $key => $schema) {
            if ($schema[2] === 'boolean') {
                $request->merge([$key => $request->boolean($key)]);
            }
        }
        $data = $request->validate(
            collect(Setting::SCHEMA)->map(fn ($s) => $s[4])->all(),
            [],
            collect(Setting::SCHEMA)->map(fn ($s) => $s[0])->all(),
        );

        $changed = Setting::store($data);
        if ($changed) {
            ActivityLog::record('settings.updated', 'Changed website settings: ' . implode(', ', array_map(fn ($k) => Setting::SCHEMA[$k][0], $changed)), null, ['changed' => $changed]);
        }

        return redirect()->route('admin.settings.edit')->with('success', $changed ? 'Settings were saved.' : 'No changes to save.');
    }
}
