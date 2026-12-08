<?php

namespace App\Http\Controllers\Admin;

use App\Admin\Resource;
use App\Admin\Resources;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Media;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

/** List, view, create, edit, toggle and delete for every App\Admin\Resource. */
class ResourceController extends Controller
{
    public function index(Request $request, string $resource): View
    {
        $r = $this->resolve($resource);
        $query = $r::query();

        if ($term = trim((string) $request->query('q'))) {
            $this->applySearch($query, $r::searchable(), $term);
        }
        foreach ($r::filters() as $name => $filter) {
            $value = $request->query($name);
            if ($value !== null && $value !== '' && array_key_exists($value, $filter['options'])) {
                $filter['apply']($query, $value);
            }
        }

        $sorts = $r::sorts();
        $sort = array_key_exists($request->query('sort'), $sorts) ? $request->query('sort') : array_key_first($sorts);
        $direction = in_array($request->query('dir'), ['asc', 'desc'], true) ? $request->query('dir') : $r::$defaultDirection;
        $query->orderBy($sorts[$sort], $direction)->orderBy($query->getModel()->getQualifiedKeyName(), $direction);

        return view('admin.resource.index', [
            'r' => $r,
            'records' => $query->paginate($r::$perPage)->withQueryString(),
            'sort' => $sort,
            'direction' => $direction,
        ]);
    }

    public function create(string $resource): View
    {
        $r = $this->resolve($resource);
        abort_unless($r::$creatable, 404);

        return view('admin.resource.form', ['r' => $r, 'record' => null]);
    }

    public function store(Request $request, string $resource): RedirectResponse
    {
        $r = $this->resolve($resource);
        abort_unless($r::$creatable, 404);

        $record = new $r::$model;
        $this->save($request, $r, $record);
        ActivityLog::record('created', "Added {$r::$singular} \"{$r::title($record)}\"", $record);

        return redirect()->route('admin.resource.index', $r::$slug)->with('success', "{$r::$singular} \"{$r::title($record)}\" was added.");
    }

    public function show(string $resource, string $id): View
    {
        $r = $this->resolve($resource);
        $record = $r::query()->findOrFail($id);

        return view('admin.resource.show', ['r' => $r, 'record' => $record, 'related' => $r::related($record)]);
    }

    public function edit(string $resource, string $id): View
    {
        $r = $this->resolve($resource);

        return view('admin.resource.form', ['r' => $r, 'record' => $r::query()->findOrFail($id)]);
    }

    public function update(Request $request, string $resource, string $id): RedirectResponse
    {
        $r = $this->resolve($resource);
        $record = $r::$model::findOrFail($id);
        $changes = $this->save($request, $r, $record);

        if ($changes) {
            ActivityLog::record('updated', "Edited {$r::$singular} \"{$r::title($record)}\"", $record, ['changed' => $changes]);
        }

        return redirect()->route('admin.resource.show', [$r::$slug, $record->getKey()])
            ->with('success', $changes ? "{$r::$singular} \"{$r::title($record)}\" was updated." : 'No changes to save.');
    }

    public function toggle(string $resource, string $id, string $field): RedirectResponse
    {
        $r = $this->resolve($resource);
        abort_unless(in_array($field, $r::toggles(), true), 404);

        $record = $r::$model::findOrFail($id);
        $record->{$field} = ! $record->{$field};
        $record->save();

        $label = collect($r::columns())->firstWhere('key', $field)['label'];
        $state = $record->{$field} ? 'on' : 'off';
        ActivityLog::record('updated', "Turned {$state} \"{$label}\" for {$r::$singular} \"{$r::title($record)}\"", $record, ['changed' => [$field]]);

        return back()->with('success', "\"{$label}\" is now {$state} for {$r::title($record)}.");
    }

    public function destroy(string $resource, string $id): RedirectResponse
    {
        $r = $this->resolve($resource);
        abort_unless($r::$deletable, 404);

        $record = $r::$model::findOrFail($id);
        $title = $r::title($record);
        $record->delete();
        $this->deleteUpload($record->photo ?? null);
        ActivityLog::record('deleted', "Deleted {$r::$singular} \"{$title}\"", $record, ['record' => $record->only(array_column($r::fields($record), 'name'))]);

        return redirect()->route('admin.resource.index', $r::$slug)->with('success', "{$r::$singular} \"{$title}\" was deleted.");
    }

    /** @return class-string<Resource> */
    private function resolve(string $slug): string
    {
        $r = Resources::find($slug);
        Gate::authorize($r::$permission);

        return $r;
    }

    private function applySearch(Builder $query, array $columns, string $term): void
    {
        $like = '%' . addcslashes($term, '%_\\') . '%';
        $query->where(function (Builder $q) use ($columns, $like) {
            foreach ($columns as $column) {
                if (str_contains($column, '.')) {
                    [$relation, $col] = explode('.', $column, 2);
                    $q->orWhereHas($relation, fn (Builder $r) => $r->where($col, 'like', $like));
                } else {
                    $q->orWhere($column, 'like', $like);
                }
            }
        });
    }

    /** Validate, fill and save. Returns the names of changed fields. */
    private function save(Request $request, string $r, Model $record): array
    {
        $fields = $r::fields($record->exists ? $record : null);
        $rules = [];
        foreach ($fields as $field) {
            $rules[$field['name']] = $field['rules'] ?? ['nullable'];
        }
        // Unticked checkboxes are not submitted at all.
        foreach ($fields as $field) {
            if ($field['type'] === 'checkbox') {
                $request->merge([$field['name'] => $request->boolean($field['name'])]);
            }
        }
        $labels = array_column($fields, 'label', 'name');
        $data = $request->validate($rules, [], $labels);

        // Photos are picked from the media library, so the form only sends the chosen URL (or id).
        $oldPhotos = [];
        foreach ($fields as $field) {
            if ($field['type'] === 'image' && ($record->{$field['name']} ?? null) !== ($data[$field['name']] ?? null)) {
                $oldPhotos[] = $record->{$field['name']};
            }
        }

        $r::fill($record, $data);
        $changes = array_keys(array_diff_key($record->getDirty(), array_flip(['updated_at'])));
        $record->save();

        foreach ($oldPhotos as $old) {
            $this->deleteUpload($old);
        }

        return $changes;
    }

    /** Remove a previously uploaded file (Unsplash ids and external URLs are left alone). */
    private function deleteUpload(?string $value): void
    {
        $prefix = Storage::disk('public')->url('');
        if ($value && Str::startsWith($value, $prefix)) {
            $path = Str::after($value, $prefix);
            // Files chosen from the media library belong to the library, not to this record.
            if (! Media::where('path', $path)->exists()) {
                Storage::disk('public')->delete($path);
            }
        }
    }
}
