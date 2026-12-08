@extends('admin.layouts.app')
@section('title', 'Settings')

@section('content')
    <div class="page-head">
        <div>
            <h1>Website settings</h1>
            <p>Contact details, social links and switches used across the website.</p>
        </div>
    </div>

    <form method="POST" action="{{ route('admin.settings.update') }}" novalidate>
        @csrf @method('PUT')
        @foreach ($groups as $group => $settings)
            <section class="card">
                <div class="card-head"><h2>{{ $group }}</h2></div>
                <div class="card-body form-grid">
                    @foreach ($settings as $s)
                        @php $key = $s['key']; $value = old($key, $values[$key]); @endphp
                        @if ($s['type'] === 'boolean')
                            <div class="field full">
                                <input type="hidden" name="{{ $key }}" value="0">
                                <label class="check"><input type="checkbox" name="{{ $key }}" value="1" @checked($value)> <span>{{ $s['label'] }}</span></label>
                            </div>
                        @else
                            <div @class(['field', 'full' => $s['type'] === 'textarea'])>
                                <label for="s-{{ $key }}">{{ $s['label'] }}</label>
                                @if ($s['type'] === 'textarea')
                                    <textarea id="s-{{ $key }}" name="{{ $key }}" rows="3" @class(['is-invalid' => $errors->has($key)])>{{ $value }}</textarea>
                                @else
                                    <input id="s-{{ $key }}" name="{{ $key }}" type="{{ $s['type'] }}" value="{{ $value }}" @class(['is-invalid' => $errors->has($key)]) @if ($s['type'] === 'url') placeholder="https://" @endif>
                                @endif
                                @error($key)<span class="error">{{ $message }}</span>@enderror
                            </div>
                        @endif
                    @endforeach
                </div>
            </section>
        @endforeach
        <div class="card" style="margin-top:20px">
            <div class="form-foot" style="border-top:0">
                <button class="btn btn-primary" type="submit">Save settings</button>
            </div>
        </div>
    </form>
@endsection
