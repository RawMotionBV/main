<nav {{ $attributes->merge(['class' => 'gc-bottom-nav']) }} aria-label="{{ __('Command navigation') }}">
    @php
        $unreadInboxCount = $unreadInboxCount ?? Auth::user()->playerMessages()->whereNull('read_at')->count();
        $unreadBattleCount = $unreadBattleCount ?? 0;
    @endphp
    <div class="gc-bottom-nav-inner">
        <a href="{{ route('dashboard') }}"
           @class(['gc-nav-item', 'gc-nav-item--active' => request()->routeIs('dashboard')])>
            <span class="gc-nav-icon" aria-hidden="true">⌂</span>
            <span>{{ __('Command') }}</span>
        </a>
        <a href="{{ route('sectors.index') }}"
           @class(['gc-nav-item', 'gc-nav-item--active' => request()->routeIs('sectors.*')])>
            <span class="gc-nav-icon" aria-hidden="true">◈</span>
            <span>{{ __('Map') }}</span>
        </a>
        <a href="{{ route('diplomacy.index') }}"
           @class(['gc-nav-item', 'gc-nav-item--active' => request()->routeIs('diplomacy.*')])>
            <span class="gc-nav-icon" aria-hidden="true">◉</span>
            <span>{{ __('Diplo') }}</span>
        </a>
        <a href="{{ route('alliances.index') }}"
           @class(['gc-nav-item', 'gc-nav-item--active' => request()->routeIs('alliances.*')])>
            <span class="gc-nav-icon" aria-hidden="true">⚑</span>
            <span>{{ __('Alliance') }}</span>
        </a>
        <a href="{{ route('combat.index') }}"
           @class(['gc-nav-item', 'gc-nav-item--active' => request()->routeIs('combat.*')])>
            <span class="gc-nav-icon" aria-hidden="true">⚔</span>
            <span>{{ __('Combat') }}</span>
        </a>
        <a href="{{ route('support.index') }}"
           @class(['gc-nav-item', 'gc-nav-item--active' => request()->routeIs('support.*')])>
            <span class="gc-nav-icon" aria-hidden="true">✉</span>
            <span>{{ __('Support') }}</span>
        </a>
        <a href="{{ route('suggestions.index') }}"
           @class(['gc-nav-item', 'gc-nav-item--active' => request()->routeIs('suggestions.*') || request()->routeIs('roadmap')])>
            <span class="gc-nav-icon" aria-hidden="true">★</span>
            <span>{{ __('Ideas') }}</span>
        </a>
        <a href="{{ route('inbox.index') }}"
           @class(['gc-nav-item', 'gc-nav-item--active' => request()->routeIs('inbox.*')])>
            <span class="gc-nav-icon" aria-hidden="true">✦</span>
            <span>{{ __('Inbox') }}@if($unreadInboxCount > 0) •{{ $unreadInboxCount }}@if($unreadBattleCount > 0)/{{ $unreadBattleCount }}⚔@endif @endif</span>
        </a>
    </div>
</nav>
