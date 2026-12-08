<?php

namespace App\Models;

use App\Admin\Resources;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/** A file in the admin media library (stored on the public disk under uploads/media). */
class Media extends Model
{
    protected $table = 'media';

    /** Allowed upload types: media type => extensions. SVG and HTML are left out on purpose (script risk). */
    public const TYPES = [
        'image' => ['jpg', 'jpeg', 'png', 'gif', 'webp'],
        'document' => ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'txt', 'csv'],
        'audio' => ['mp3', 'wav', 'ogg'],
        'video' => ['mp4', 'webm', 'mov'],
        'archive' => ['zip'],
    ];

    public const TYPE_LABELS = ['image' => 'Images', 'document' => 'Documents', 'audio' => 'Audio', 'video' => 'Video', 'archive' => 'Archives'];

    public const MAX_KB = 10240;

    protected $fillable = [
        'user_id', 'path', 'original_name', 'title', 'alt_text', 'caption', 'description',
        'mime_type', 'extension', 'type', 'size', 'width', 'height',
    ];

    public static function allExtensions(): array
    {
        return array_merge(...array_values(self::TYPES));
    }

    public static function typeForExtension(string $extension): string
    {
        foreach (self::TYPES as $type => $extensions) {
            if (in_array($extension, $extensions, true)) {
                return $type;
            }
        }

        return 'document';
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function url(): string
    {
        return Storage::disk('public')->url($this->path);
    }

    public function isImage(): bool
    {
        return $this->type === 'image';
    }

    public function fileName(): string
    {
        return basename($this->path);
    }

    public function humanSize(): string
    {
        $bytes = $this->size;
        foreach (['B', 'KB', 'MB', 'GB'] as $i => $unit) {
            if ($bytes < 1024 || $unit === 'GB') {
                return ($i === 0 ? $bytes : number_format($bytes, 1)) . ' ' . $unit;
            }
            $bytes /= 1024;
        }
    }

    /** Website records whose photo is this file: [['label' => 'Event', 'title' => ..., 'url' => admin link]]. */
    public function usages(): array
    {
        $url = $this->url();
        $found = [];
        foreach (Resources::ALL as $resource) {
            $columns = array_column(array_filter($resource::fields(), fn ($f) => $f['type'] === 'image'), 'name');
            foreach ($columns as $column) {
                foreach ($resource::$model::where($column, $url)->get() as $record) {
                    $found[] = [
                        'label' => $resource::$singular,
                        'title' => $resource::title($record),
                        'url' => route('admin.resource.show', [$resource::$slug, $record->getKey()]),
                    ];
                }
            }
        }

        return $found;
    }

    /** Remove the stored file. */
    public function deleteFile(): void
    {
        Storage::disk('public')->delete($this->path);
    }
}
