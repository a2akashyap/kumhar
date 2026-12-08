@extends('admin.layouts.app')
@section('title', 'Message from ' . $message->name)

@section('content')
    <div class="page-head">
        <div>
            <div class="crumb"><a href="{{ route('admin.messages.index') }}">Contact messages</a> ›</div>
            <h1>Message from {{ $message->name }}</h1>
        </div>
        <div class="actions">
            @if ($message->email)
                <a class="btn btn-primary" href="mailto:{{ $message->email }}?subject={{ rawurlencode('Re: ' . $message->topic . ' — Bardiya Samaj Indore') }}">Reply by email</a>
            @endif
            @if ($message->mobile)
                <a class="btn btn-outline" href="tel:+91{{ $message->mobile }}">Call</a>
            @endif
            <form method="POST" action="{{ route('admin.messages.toggle', $message) }}">
                @csrf
                <button class="btn btn-outline" type="submit">Mark as unread</button>
            </form>
            <form method="POST" action="{{ route('admin.messages.destroy', $message) }}" data-confirm="Delete this message from {{ $message->name }}?">
                @csrf @method('DELETE')
                <button class="btn btn-danger" type="submit">Delete</button>
            </form>
        </div>
    </div>

    <div class="card">
        <dl class="details">
            <dt>Name</dt><dd>{{ $message->name }}</dd>
            <dt>Mobile</dt><dd>{{ $message->mobile ?? '—' }}</dd>
            <dt>Email</dt><dd>{{ $message->email ?? '—' }}</dd>
            <dt>Topic</dt><dd><span class="badge">{{ $message->topic }}</span></dd>
            <dt>Received</dt><dd>{{ $message->created_at->format('l, j F Y, g:i A') }}</dd>
            <dt>Message</dt><dd>{{ $message->message }}</dd>
        </dl>
    </div>
@endsection
