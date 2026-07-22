<aside {{ $attributes->merge(['class' => 'gc-sidebar']) }} aria-label="{{ __('Command navigation') }}">
    <div class="gc-sidebar-brand">
        <a href="{{ route('dashboard') }}" class="flex items-center gap-3 group">
            <x-application-logo class="h-10 w-10 shrink-0 text-gc-accent group-hover:text-gc-accent-hover transition-colors" />
            <div>
                <p class="gc-label-tactical text-gc-muted">{{ __('Galactic Commander') }}</p>
                <p class="font-tactical text-sm font-semibold text-gc-accent mt-0.5 tracking-wide group-hover:text-gc-accent-hover transition-colors">{{ __('Ops console') }}</p>
            </div>
        </a>
    </div>

    <nav class="gc-sidebar-nav" aria-label="{{ __('Command sections') }}">
        <p class="gc-sidebar-group-label">{{ __('Command') }}</p>
        <a href="{{ route('dashboard') }}"
           @class(['gc-sidebar-link', 'gc-sidebar-link--active' => request()->routeIs('dashboard')])>
            <span aria-hidden="true">⌂</span>
            <span>{{ __('Operations dashboard') }}</span>
        </a>

        <p class="gc-sidebar-group-label mt-4">{{ __('Theater') }}</p>
        <a href="{{ route('sectors.index') }}"
           @class(['gc-sidebar-link', 'gc-sidebar-link--active' => request()->routeIs('sectors.*')])>
            <span aria-hidden="true">◈</span>
            <span>{{ __('Sector map') }}</span>
        </a>
        <a href="{{ route('combat.index') }}"
           @class(['gc-sidebar-link', 'gc-sidebar-link--active' => request()->routeIs('combat.*')])>
            <span aria-hidden="true">⚔</span>
            <span>{{ __('Combat') }}</span>
        </a>
        <a href="{{ route('fleet-support.index') }}"
           @class(['gc-sidebar-link', 'gc-sidebar-link--active' => request()->routeIs('fleet-support.*') || request()->routeIs('planets.fleet-support*')])>
            <span aria-hidden="true">⛨</span>
            <span>{{ __('Support & intercept') }}</span>
        </a>
        <a href="{{ route('attack.index') }}"
           @class(['gc-sidebar-link', 'gc-sidebar-link--active' => request()->routeIs('attack.*') || request()->routeIs('planets.attack*')])>
            <span aria-hidden="true">◎</span>
            <span>{{ __('Fleet strike') }}</span>
        </a>
        <a href="{{ route('war.index') }}"
           @class(['gc-sidebar-link', 'gc-sidebar-link--active' => request()->routeIs('war.*')])>
            <span aria-hidden="true">☄</span>
            <span>{{ __('War') }}</span>
        </a>
        <a href="{{ route('battles.index') }}"
           @class(['gc-sidebar-link', 'gc-sidebar-link--active' => request()->routeIs('battles.*')])>
            <span aria-hidden="true">📜</span>
            <span>{{ __('Battle history') }}</span>
        </a>
        <a href="{{ route('research.index') }}"
           @class(['gc-sidebar-link', 'gc-sidebar-link--active' => request()->routeIs('research.*') || request()->routeIs('queues.research*')])>
            <span aria-hidden="true">⌬</span>
            <span>{{ __('Research') }}</span>
        </a>
        <a href="{{ route('buildings.index') }}"
           @class(['gc-sidebar-link', 'gc-sidebar-link--active' => request()->routeIs('buildings.*') || request()->routeIs('planets.buildings*')])>
            <span aria-hidden="true">▣</span>
            <span>{{ __('Buildings') }}</span>
        </a>
        <a href="{{ route('fleets.index') }}"
           @class(['gc-sidebar-link', 'gc-sidebar-link--active' => request()->routeIs('fleets.*') || request()->routeIs('planets.fleets*')])>
            <span aria-hidden="true">🛸</span>
            <span>{{ __('Fleets') }}</span>
        </a>
        <a href="{{ route('shipyard.index') }}"
           @class(['gc-sidebar-link', 'gc-sidebar-link--active' => request()->routeIs('shipyard.*') || request()->routeIs('planets.shipyard') || request()->routeIs('queues.shipyard*')])>
            <span aria-hidden="true">⛭</span>
            <span>{{ __('Shipyard') }}</span>
        </a>
        <a href="{{ route('alliances.index') }}"
           @class(['gc-sidebar-link', 'gc-sidebar-link--active' => request()->routeIs('alliances.*')])>
            <span aria-hidden="true">⚑</span>
            <span>{{ __('Alliances') }}</span>
        </a>
        <a href="{{ route('season.progress') }}"
           @class(['gc-sidebar-link', 'gc-sidebar-link--active' => request()->routeIs('season.*')])>
            <span aria-hidden="true">◆</span>
            <span>{{ __('Season unlocks') }}</span>
        </a>
        <a href="{{ route('diplomacy.index') }}"
           @class(['gc-sidebar-link', 'gc-sidebar-link--active' => request()->routeIs('diplomacy.*')])>
            <span aria-hidden="true">◉</span>
            <span>{{ __('Diplomacy') }}</span>
        </a>
    </nav>

    <div class="gc-sidebar-footer font-sans text-[11px] text-gc-muted space-y-2">
        <p class="text-gc-text truncate">{{ Auth::user()->name }}</p>
        <a href="{{ route('profile.edit') }}" class="gc-sidebar-link gc-sidebar-link--compact">{{ __('Profile') }}</a>
        <a href="{{ route('support.index') }}" class="gc-sidebar-link gc-sidebar-link--compact">{{ __('Help tickets') }}</a>
        @if (Auth::user()->isAdmin())
            <a href="{{ route('admin.dashboard') }}" class="gc-sidebar-link gc-sidebar-link--compact text-gc-warning">{{ __('Admin') }}</a>
        @endif
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="gc-sidebar-link gc-sidebar-link--compact w-full text-left">{{ __('Sign out') }}</button>
        </form>
    </div>
</aside>
