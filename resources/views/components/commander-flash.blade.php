@if (session('status'))
    <div class="gc-flash gc-flash--success" role="status">
        <span aria-hidden="true">✓</span>
        <span>{{ session('status') }}</span>
    </div>
@endif

@php
    $flashErrors = collect($errors->getMessages())->flatten()->filter();
@endphp

@if ($flashErrors->isNotEmpty())
    <div class="gc-flash gc-flash--danger" role="alert">
        <span aria-hidden="true">!</span>
        <ul class="space-y-1 list-none">
            @foreach ($flashErrors as $message)
                <li>{{ $message }}</li>
            @endforeach
        </ul>
    </div>
@endif
