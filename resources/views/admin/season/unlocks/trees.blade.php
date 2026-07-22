<x-admin-layout>
    @include('admin.partials.page-header', ['title' => __('Season unlock trees')])

    @if (session('status'))
        <p class="gc-flash gc-flash--success mb-4">{{ session('status') }}</p>
    @endif

    <form method="POST" action="{{ route('admin.season-unlocks.store') }}" class="gc-panel gc-panel-body mb-6 space-y-3 max-w-xl">
        @csrf
        <h2 class="gc-section-title">{{ __('New tree') }}</h2>
        <input type="text" name="name" class="gc-admin-input w-full" placeholder="{{ __('Name') }}" required>
        <select name="category" class="gc-admin-input w-full">
            @foreach (\App\Enums\SeasonUnlockTreeCategory::cases() as $cat)
                <option value="{{ $cat->value }}">{{ $cat->label() }}</option>
            @endforeach
        </select>
        <textarea name="description" rows="2" class="gc-admin-input w-full" placeholder="{{ __('Description') }}"></textarea>
        <button type="submit" class="gc-admin-btn gc-admin-btn--primary">{{ __('Create tree') }}</button>
    </form>

    <ul class="space-y-3">
        @foreach ($trees as $tree)
            <li class="gc-panel gc-panel-body flex items-center justify-between gap-4">
                <div>
                    <p class="font-tactical text-gc-text">{{ $tree->name }}</p>
                    <p class="text-xs text-gc-muted">{{ $tree->category->label() }} · {{ $tree->nodes_count }} {{ __('nodes') }}</p>
                </div>
                <a href="{{ route('admin.season-unlocks.edit', $tree) }}" class="gc-admin-btn">{{ __('Manage nodes') }}</a>
            </li>
        @endforeach
    </ul>
</x-admin-layout>
