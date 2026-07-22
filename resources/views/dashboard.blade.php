<x-commander-layout>
    <x-slot name="header">
        <header class="sticky top-0 z-30 border-b border-gc-border bg-gc-bg lg:hidden gc-bridge-header">
            <div class="gc-page-wrap py-4 lg:py-6 lg:border-b-0">
                <p class="gc-label-tactical mb-1">{{ __('Galactic Commander') }}</p>
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <h1 class="gc-heading-page text-xl lg:text-2xl leading-tight">
                            @if ($playerProfile)
                                {{ __('Cmd. :name', ['name' => $playerProfile->commander_name]) }}
                            @else
                                {{ __('Cmd. :name', ['name' => Auth::user()->name]) }}
                            @endif
                        </h1>
                        @if ($playerProfile && $progression)
                            <p class="font-sans text-xs text-gc-accent mt-1 gc-data">
                                {{ __('Level :level · Day :day · :faction', [
                                    'level' => $progression['level'],
                                    'day' => $playerProfile->current_day,
                                    'faction' => $playerProfile->faction_name,
                                ]) }}
                            </p>
                        @else
                            <p class="font-sans text-xs text-gc-accent mt-1 gc-data">{{ __('Rank · Fleet Captain') }}</p>
                        @endif
                    </div>
                    <div class="text-right font-sans text-xs shrink-0 lg:hidden">
                        <p class="text-gc-success gc-data">● {{ __('LINKED') }}</p>
                        <p class="text-gc-muted gc-data mt-1">{{ now()->format('H:i') }} UTC</p>
                        @if (! ($onboarding['active'] ?? false))
                            <a href="{{ route('onboarding.guide') }}" class="block mt-1 text-gc-cyan/90 hover:text-gc-cyan">{{ __('Training') }}</a>
                        @endif
                    </div>
                    <div class="hidden lg:block text-right font-sans text-xs text-gc-secondary shrink-0">
                        <p class="text-gc-success gc-data">● {{ __('LINKED') }}</p>
                        <p class="gc-data mt-1">{{ now()->format('H:i') }} UTC</p>
                    </div>
                </div>
                @if ($progression)
                    <div class="mt-3 max-w-xl lg:max-w-md">
                        <div class="flex justify-between font-tactical text-[11px] text-gc-muted mb-1">
                            <span>{{ __('Command XP') }}</span>
                            <span class="gc-data">{{ $progression['current'] }} / {{ $progression['needed'] }}</span>
                        </div>
                        <div class="h-1.5 rounded-full bg-gc-s2 border border-gc-border overflow-hidden">
                            <div class="h-full bg-gc-accent/80 transition-all" style="width: {{ $progression['percent'] }}%"></div>
                        </div>
                    </div>
                @endif
            </div>
        </header>
    </x-slot>

    @include('dashboard.partials.command-body')

    <x-whats-new-modal :highlight="$whatsNewHighlight ?? null" />
</x-commander-layout>
