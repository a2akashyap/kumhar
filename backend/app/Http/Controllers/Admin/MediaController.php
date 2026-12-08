<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Media;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;

/** The media library: upload, browse, search, filter, edit details and delete files. */
class MediaController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        Gate::authorize('media.manage');

        $picker = $request->boolean('picker');
        $query = Media::query();
        $this->applyFilters($query, $request, $picker);

        if ($picker) {
            $page = $query->latest()->latest('id')->paginate(18)->withQueryString();

            return response()->json([
                'data' => $page->map(fn (Media $m) => ['id' => $m->id, 'url' => $m->url(), 'title' => $m->title, 'alt' => $m->alt_text])->values(),
                // Relative, so the picker keeps working whichever host the admin is opened on.
                'next' => ($next = $page->nextPageUrl()) ? parse_url($next, PHP_URL_PATH) . '?' . parse_url($next, PHP_URL_QUERY) : null,
                'total' => $page->total(),
            ]);
        }

        $view = $request->query('view') === 'list' ? 'list' : 'grid';
        $months = Media::latest()->pluck('created_at')->map(fn ($d) => $d->format('Y-m'))->unique()->values();

        return view('admin.media.index', [
            'items' => $query->latest()->latest('id')->paginate($view === 'grid' ? 24 : 20)->withQueryString(),
            'view' => $view,
            'months' => $months,
            'total' => Media::count(),
            'maxMb' => Media::MAX_KB / 1024,
        ]);
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        Gate::authorize('media.manage');

        $request->validate([
            'files' => ['required', 'array', 'max:20'],
            'files.*' => ['file', 'max:' . Media::MAX_KB, 'mimes:' . implode(',', Media::allExtensions()), 'extensions:' . implode(',', Media::allExtensions())],
        ], [
            'files.required' => 'Choose at least one file to upload.',
            'files.*.uploaded' => 'The file could not be uploaded. It may be larger than the server allows (' . ini_get('upload_max_filesize') . ').',
            'files.*.max' => 'Files can be at most ' . (Media::MAX_KB / 1024) . ' MB.',
            'files.*.mimes' => 'This type of file is not allowed.',
            'files.*.extensions' => 'This type of file is not allowed.',
        ]);

        $saved = collect($request->file('files'))->map(fn (UploadedFile $file) => $this->storeFile($file));
        ActivityLog::record('created', 'Uploaded ' . Str::plural('file', $saved->count()) . ': ' . $saved->pluck('title')->implode(', '), $saved->first(), ['count' => $saved->count()]);

        if ($request->expectsJson()) {
            return response()->json(['data' => $saved->map(fn (Media $m) => ['id' => $m->id, 'title' => $m->title, 'url' => $m->url()])], 201);
        }

        return redirect()->route('admin.media.index')->with('success', $saved->count() . ' ' . Str::plural('file', $saved->count()) . ' uploaded.');
    }

    public function show(Media $media): View
    {
        Gate::authorize('media.manage');

        return view('admin.media.show', ['media' => $media->load('uploader'), 'usages' => $media->usages()]);
    }

    public function update(Request $request, Media $media): RedirectResponse
    {
        Gate::authorize('media.manage');

        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'alt_text' => ['nullable', 'string', 'max:150'],
            'caption' => ['nullable', 'string', 'max:300'],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);

        $media->fill($data);
        $changes = array_keys($media->getDirty());
        $media->save();
        if ($changes) {
            ActivityLog::record('updated', "Edited media \"{$media->title}\"", $media, ['changed' => $changes]);
        }

        return redirect()->route('admin.media.show', $media)->with('success', $changes ? 'Media details saved.' : 'No changes to save.');
    }

    public function destroy(Media $media): RedirectResponse
    {
        Gate::authorize('media.manage');

        $this->remove($media);

        return redirect()->route('admin.media.index')->with('success', "\"{$media->title}\" was deleted.");
    }

    public function bulkDestroy(Request $request): RedirectResponse
    {
        Gate::authorize('media.manage');

        $ids = $request->validate(['ids' => ['required', 'array'], 'ids.*' => ['integer']], ['ids.required' => 'Select at least one file first.'])['ids'];
        $items = Media::whereIn('id', $ids)->get();
        $items->each(fn (Media $m) => $this->remove($m));

        return redirect()->route('admin.media.index')->with('success', $items->count() . ' ' . Str::plural('file', $items->count()) . ' deleted.');
    }

    private function storeFile(UploadedFile $file): Media
    {
        $extension = strtolower($file->getClientOriginalExtension());
        $base = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
        $name = (Str::slug($base) ?: 'file') . '-' . Str::lower(Str::random(6)) . '.' . $extension;
        $type = Media::typeForExtension($extension);
        $size = $file->getSize();
        $mime = $file->getMimeType() ?: 'application/octet-stream';
        $dimensions = $type === 'image' ? @getimagesize($file->getRealPath()) : false;
        $path = $file->storeAs('uploads/media/' . date('Y/m'), $name, 'public');

        return Media::create([
            'user_id' => auth()->id(),
            'path' => $path,
            'original_name' => $file->getClientOriginalName(),
            'title' => Str::limit(trim(Str::headline($base)) ?: $name, 150, ''),
            'mime_type' => $mime,
            'extension' => $extension,
            'type' => $type,
            'size' => $size,
            'width' => $dimensions[0] ?? null,
            'height' => $dimensions[1] ?? null,
        ]);
    }

    private function remove(Media $media): void
    {
        $media->delete();
        $media->deleteFile();
        ActivityLog::record('deleted', "Deleted media \"{$media->title}\" ({$media->original_name})", $media);
    }

    private function applyFilters(Builder $query, Request $request, bool $picker): void
    {
        if ($picker) {
            $query->where('type', 'image');
        } elseif (array_key_exists((string) $request->query('type'), Media::TYPE_LABELS)) {
            $query->where('type', $request->query('type'));
        }

        if ($term = trim((string) $request->query('q'))) {
            $like = '%' . addcslashes($term, '%_\\') . '%';
            $query->where(fn ($q) => $q->where('title', 'like', $like)->orWhere('original_name', 'like', $like)
                ->orWhere('alt_text', 'like', $like)->orWhere('caption', 'like', $like)->orWhere('description', 'like', $like));
        }

        if (preg_match('/^(\d{4})-(\d{2})$/', (string) $request->query('month'), $m) && (int) $m[2] >= 1 && (int) $m[2] <= 12) {
            $start = Carbon::create((int) $m[1], (int) $m[2], 1)->startOfMonth();
            $query->whereBetween('created_at', [$start, $start->copy()->endOfMonth()]);
        }
    }
}
