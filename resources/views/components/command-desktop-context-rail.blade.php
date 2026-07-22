@props(['title'])

<aside class="gc-desktop-subpage-aside" aria-label="{{ __('Command links') }}">
    <div class="gc-panel gc-panel-compact">
        <p class="gc-section-subtitle mb-2">{{ __('Command center') }}</p>
        <nav class="flex flex-col gap-1 font-mono text-xs">
            <a href="{{ route('dashboard') }}" class="gc-sidebar-link gc-sidebar-link--compact">{{ __('Operations dashboard') }}</a>
            <a href="{{ route('sectors.index') }}" class="gc-sidebar-link gc-sidebar-link--compact">{{ __('Sector map') }}</a>
            <a href="{{ route('diplomacy.index') }}" class="gc-sidebar-link gc-sidebar-link--compact">{{ __('Diplomacy') }}</a>
            <a href="{{ route('combat.index') }}" class="gc-sidebar-link gc-sidebar-link--compact">{{ __('Combat') }}</a>
        </nav>
    </div>
    @if ($title ?? false)
        <div class="gc-panel gc-panel-compact font-mono text-[10px] text-gc-muted leading-relaxed">
            {{ __('Viewing: :view', ['view' => $title]) }}
        </div>
    @endif
</aside>
