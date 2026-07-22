<x-commander-layout>
    <x-slot name="header">
        <header class="sticky top-0 z-10 border-b border-gc-border bg-gc-bg lg:static gc-bridge-header">
            <div class="gc-page-wrap py-4">
                <p class="font-mono text-[10px] uppercase tracking-[0.35em] text-gc-muted mb-1">{{ __('Alliances') }}</p>
                <h1 class="text-xl font-semibold text-gc-text">{{ __('Found alliance') }}</h1>
            </div>
        </header>
    </x-slot>

    <div class="gc-page-wrap gc-desktop-subpage max-w-xl">
        @if (! $round || ! $sector)
            <x-empty-state :title="__('Cannot found')" :body="__('You need an active round and a current sector (planet).')" icon="⚑" />
        @else
            <form method="POST" action="{{ route('alliances.store') }}" class="gc-panel gc-panel-body space-y-4">
                @csrf
                <p class="text-sm text-gc-muted">{{ __('Planet') }}: <strong class="text-gc-text">{{ $sector->name }}</strong> · {{ __('Activation fee') }}: 9.99 EUR / round</p>

                <label class="block space-y-1">
                    <span class="gc-label-tactical">{{ __('Alliance name') }}</span>
                    <input type="text" name="name" value="{{ old('name') }}" required class="gc-input w-full" maxlength="120">
                </label>
                <label class="block space-y-1">
                    <span class="gc-label-tactical">{{ __('Tag') }}</span>
                    <input type="text" name="tag" value="{{ old('tag') }}" required class="gc-input w-full" maxlength="6">
                </label>
                <label class="block space-y-1">
                    <span class="gc-label-tactical">{{ __('Description') }}</span>
                    <textarea name="description" rows="3" class="gc-input w-full">{{ old('description') }}</textarea>
                </label>

                <button type="submit" class="gc-btn gc-btn-primary">{{ __('Create (activation pending)') }}</button>
            </form>
        @endif
    </div>
</x-commander-layout>
