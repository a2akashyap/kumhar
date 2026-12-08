@if (session('success'))
    <div class="alert alert-success" role="status" data-autohide>{{ session('success') }}</div>
@endif
@if (session('error'))
    <div class="alert alert-error" role="alert">{{ session('error') }}</div>
@endif
@if ($errors->any())
    <div class="alert alert-error" role="alert">
        <div>
            <strong>Please correct the highlighted {{ Str::plural('field', $errors->count()) }}.</strong>
            <ul>
                @foreach ($errors->all() as $message)
                    <li>{{ $message }}</li>
                @endforeach
            </ul>
        </div>
    </div>
@endif
