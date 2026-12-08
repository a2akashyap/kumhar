@extends('admin.layouts.app')
@section('title', $media->title)

@section('content')
    <div class="page-head">
        <div>
            <div class="crumb"><a href="{{ route('admin.media.index') }}">Media library</a> ›</div>
            <h1>{{ $media->title }}</h1>
        </div>
        <div class="actions">
            <a class="btn btn-outline" href="{{ $media->url() }}" target="_blank" rel="noopener">{{ $media->isImage() ? 'View full size' : 'Open file' }} ↗</a>
            <a class="btn btn-outline" href="{{ $media->url() }}" download="{{ $media->original_name }}">Download</a>
            <form method="POST" action="{{ route('admin.media.destroy', $media) }}"
                  data-confirm="Delete &quot;{{ $media->title }}&quot; permanently?{{ $usages ? ' It is used on ' . count($usages) . ' website ' . Str::plural('item', count($usages)) . ' and will show as a broken image.' : '' }}">
                @csrf @method('DELETE')
                <button class="btn btn-danger" type="submit">Delete permanently</button>
            </form>
        </div>
    </div>

    <div class="media-detail">
        <div class="card media-preview">
            <div class="card-body">
                @switch($media->type)
                    @case('image')
                        <img src="{{ $media->url() }}" alt="{{ $media->alt_text }}">
                        @break
                    @case('video')
                        <video src="{{ $media->url() }}" controls preload="metadata"></video>
                        @break
                    @case('audio')
                        <audio src="{{ $media->url() }}" controls preload="metadata"></audio>
                        @break
                    @default
                        <div class="media-thumb file big" data-type="{{ $media->type }}">{{ strtoupper($media->extension) }}</div>
                @endswitch
            </div>
            <dl class="details compact">
                <dt>File name</dt><dd>{{ $media->fileName() }}</dd>
                <dt>Original name</dt><dd>{{ $media->original_name }}</dd>
                <dt>File type</dt><dd>{{ $media->mime_type }}</dd>
                <dt>File size</dt><dd>{{ $media->humanSize() }}</dd>
                @if ($media->width)<dt>Dimensions</dt><dd>{{ $media->width }} × {{ $media->height }} pixels</dd>@endif
                <dt>Uploaded</dt><dd>{{ $media->created_at->format('d M Y, g:i A') }}{{ $media->uploader ? ' by ' . $media->uploader->name : '' }}</dd>
                <dt>Used on</dt>
                <dd>
                    @forelse ($usages as $use)
                        <a href="{{ $use['url'] }}">{{ $use['label'] }}: {{ $use['title'] }}</a><br>
                    @empty
                        <span class="muted">Not used on the website yet.</span>
                    @endforelse
                </dd>
            </dl>
        </div>

        <form class="card" method="POST" action="{{ route('admin.media.update', $media) }}" novalidate>
            @csrf @method('PUT')
            <div class="card-body form-grid">
                @include('admin.partials.field', ['field' => ['name' => 'title', 'label' => 'Title', 'type' => 'text', 'rules' => ['required'], 'full' => true], 'value' => old('title', $media->title)])
                @if ($media->isImage())
                    @include('admin.partials.field', ['field' => ['name' => 'alt_text', 'label' => 'Alternative text', 'type' => 'text', 'full' => true, 'help' => 'Describe the image for people who cannot see it. Leave empty if it is purely decorative.'], 'value' => old('alt_text', $media->alt_text)])
                @endif
                @include('admin.partials.field', ['field' => ['name' => 'caption', 'label' => 'Caption', 'type' => 'textarea', 'full' => true], 'value' => old('caption', $media->caption)])
                @include('admin.partials.field', ['field' => ['name' => 'description', 'label' => 'Description', 'type' => 'textarea', 'full' => true], 'value' => old('description', $media->description)])
                <div class="field full">
                    <label for="file-url">File URL</label>
                    <div class="copy-row">
                        <input type="text" id="file-url" value="{{ $media->url() }}" readonly>
                        <button class="btn btn-outline" type="button" data-copy="{{ $media->url() }}">Copy URL</button>
                    </div>
                    <span class="help">Paste this into any photo field, or use “Choose from media library” on the form.</span>
                </div>
            </div>
            <div class="form-foot">
                <a class="btn btn-ghost" href="{{ route('admin.media.index') }}">Back to library</a>
                <button class="btn btn-primary" type="submit">Save changes</button>
            </div>
        </form>
    </div>
@endsection
