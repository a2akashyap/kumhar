@extends('admin.layouts.app')
@section('title', $record ? 'Edit ' . $r::title($record) : 'Add ' . Str::lower($r::$singular))

@section('content')
    <div class="page-head">
        <div>
            <div class="crumb"><a href="{{ route('admin.resource.index', $r::$slug) }}">{{ $r::$label }}</a> ›</div>
            <h1>{{ $record ? 'Edit ' . $r::title($record) : 'Add ' . Str::lower($r::$singular) }}</h1>
        </div>
    </div>

    <form class="card" method="POST" enctype="multipart/form-data" novalidate
          action="{{ $record ? route('admin.resource.update', [$r::$slug, $record->getKey()]) : route('admin.resource.store', $r::$slug) }}">
        @csrf
        @if ($record) @method('PUT') @endif
        <div class="card-body form-grid">
            @foreach ($r::fields($record) as $field)
                @include('admin.partials.field', ['field' => $field, 'value' => old($field['name'], $r::formValue($record, $field))])
            @endforeach
        </div>
        <div class="form-foot">
            <a class="btn btn-ghost" href="{{ $record ? route('admin.resource.show', [$r::$slug, $record->getKey()]) : route('admin.resource.index', $r::$slug) }}">Cancel</a>
            <button class="btn btn-primary" type="submit">{{ $record ? 'Save changes' : 'Add ' . Str::lower($r::$singular) }}</button>
        </div>
    </form>
@endsection
