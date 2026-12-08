@extends('admin.layouts.app')
@section('title', 'Media library')

@php
    $filtered = request()->hasAny(['q', 'type', 'month']);
@endphp

@section('content')
    <div class="page-head">
        <div>
            <h1>Media library</h1>
            <p>Images and files you can reuse across the website. {{ $total }} {{ Str::plural('file', $total) }} in total.</p>
        </div>
        <div class="actions">
            <button class="btn btn-primary" type="button" data-toggle-upload aria-expanded="false" aria-controls="upload-panel">Add new file</button>
        </div>
    </div>

    <div class="card upload-panel" id="upload-panel" hidden>
        <div class="card-body">
            <form action="{{ route('admin.media.store') }}" method="POST" enctype="multipart/form-data"
                  data-dropzone data-url="{{ route('admin.media.store') }}" data-token="{{ csrf_token() }}">
                @csrf
                <div class="dropzone" data-drop-target>
                    <strong>Drop files here to upload</strong>
                    <span class="muted">or</span>
                    <label class="btn btn-outline" for="media-files">Select files</label>
                    <input class="sr-only" type="file" id="media-files" name="files[]" multiple
                           accept="{{ '.' . implode(',.', \App\Models\Media::allExtensions()) }}">
                    <small>Images, PDF, Office documents, audio, video and ZIP. Maximum {{ $maxMb }} MB per file.</small>
                </div>
                <noscript><button class="btn btn-primary" type="submit">Upload</button></noscript>
                <ul class="upload-list" data-upload-list aria-live="polite"></ul>
            </form>
        </div>
    </div>

    <form id="bulk-form" method="POST" action="{{ route('admin.media.bulk-destroy') }}" data-confirm="Delete the selected files permanently? Pages that use them will show a broken image.">
        @csrf @method('DELETE')
    </form>

    <div class="card">
        <form class="toolbar" method="GET" role="search">
            <input type="hidden" name="view" value="{{ $view }}">
            <div class="search">
                <label class="sr-only" for="q">Search media</label>
                <input id="q" type="search" name="q" value="{{ request('q') }}" placeholder="Search title, file name, caption or description…">
            </div>
            <label class="sr-only" for="f-type">File type</label>
            <select id="f-type" name="type" data-autosubmit>
                <option value="">All media items</option>
                @foreach (\App\Models\Media::TYPE_LABELS as $value => $label)
                    <option value="{{ $value }}" @selected(request('type') === $value)>{{ $label }}</option>
                @endforeach
            </select>
            <label class="sr-only" for="f-month">Uploaded in</label>
            <select id="f-month" name="month" data-autosubmit>
                <option value="">All dates</option>
                @foreach ($months as $month)
                    <option value="{{ $month }}" @selected(request('month') === $month)>{{ \Illuminate\Support\Carbon::createFromFormat('Y-m-d', $month . '-01')->format('F Y') }}</option>
                @endforeach
            </select>
            <button class="btn btn-outline" type="submit">Search</button>
            @if ($filtered)<a class="btn btn-ghost" href="{{ route('admin.media.index', ['view' => $view]) }}">Clear</a>@endif
            <div class="view-switch" role="group" aria-label="Layout">
                <a href="{{ request()->fullUrlWithQuery(['view' => 'grid', 'page' => null]) }}" @class(['active' => $view === 'grid']) @if ($view === 'grid') aria-current="true" @endif>Grid</a>
                <a href="{{ request()->fullUrlWithQuery(['view' => 'list', 'page' => null]) }}" @class(['active' => $view === 'list']) @if ($view === 'list') aria-current="true" @endif>List</a>
            </div>
        </form>

        @if ($items->isNotEmpty())
            <div class="bulk-bar">
                <label class="check"><input type="checkbox" data-select-all> <span>Select all on this page</span></label>
                <span class="muted" data-selected-count aria-live="polite"></span>
                <button class="btn btn-danger btn-sm" type="submit" form="bulk-form" data-bulk-delete disabled>Delete selected</button>
                <span class="count-inline muted">{{ $items->total() }} {{ Str::plural('item', $items->total()) }}</span>
            </div>
        @endif

        @if ($items->isEmpty())
            <div class="empty">{{ $filtered ? 'No media found for this search.' : 'Nothing here yet. Use “Add new file” to upload your first image or file.' }}</div>
        @elseif ($view === 'grid')
            <ul class="media-grid">
                @foreach ($items as $m)
                    <li class="media-item">
                        <label class="pick" title="Select {{ $m->title }}">
                            <input type="checkbox" name="ids[]" value="{{ $m->id }}" form="bulk-form" data-select-item>
                            <span class="sr-only">Select {{ $m->title }}</span>
                        </label>
                        <a class="media-open" href="{{ route('admin.media.show', $m) }}">
                            @include('admin.media.preview', ['m' => $m])
                            <span class="media-name">{{ $m->title }}</span>
                            <small>{{ strtoupper($m->extension) }} · {{ $m->humanSize() }}</small>
                        </a>
                    </li>
                @endforeach
            </ul>
        @else
            <div class="table-wrap">
                <table>
                    <thead>
                    <tr>
                        <th scope="col"><span class="sr-only">Select</span></th>
                        <th scope="col">File</th><th scope="col">Type</th><th scope="col">Size</th><th scope="col">Uploaded by</th><th scope="col">Date</th>
                        <th scope="col"><span class="sr-only">Actions</span></th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach ($items as $m)
                        <tr>
                            <td><input type="checkbox" name="ids[]" value="{{ $m->id }}" form="bulk-form" data-select-item aria-label="Select {{ $m->title }}"></td>
                            <td>
                                <a class="media-row" href="{{ route('admin.media.show', $m) }}">
                                    @include('admin.media.preview', ['m' => $m, 'small' => true])
                                    <span><strong>{{ $m->title }}</strong><small class="list-sub">{{ $m->fileName() }}</small></span>
                                </a>
                            </td>
                            <td><span class="badge badge-grey">{{ \App\Models\Media::TYPE_LABELS[$m->type] ?? $m->type }}</span></td>
                            <td>{{ $m->humanSize() }}</td>
                            <td>{{ $m->uploader?->name ?? '—' }}</td>
                            <td title="{{ $m->created_at->format('d M Y, g:i A') }}">{{ $m->created_at->format('d M Y') }}</td>
                            <td class="actions-cell">
                                <button class="btn btn-outline btn-sm" type="button" data-copy="{{ $m->url() }}">Copy URL</button>
                                <a class="btn btn-outline btn-sm" href="{{ route('admin.media.show', $m) }}">Edit</a>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        {{ $items->links() }}
    </div>
@endsection
