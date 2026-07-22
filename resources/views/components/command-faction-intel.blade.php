@props(['playerProfile' => null])

<section class="gc-panel gc-panel-compact gc-panel--intel hidden lg:block" aria-labelledby="faction-intel-heading">
    <h2 id="faction-intel-heading" class="gc-section-title">{{ __('Faction intelligence') }}</h2>
    @if ($playerProfile)
        <p class="font-sans text-sm text-gc-text">{{ __('Registered command') }}</p>
        <p class="gc-heading-page text-base mt-1">{{ $playerProfile->faction_name }}</p>
        <p class="font-sans text-xs text-gc-secondary mt-2 leading-relaxed">
            {{ __('Monitor standing and transmissions on the diplomacy channel.') }}
        </p>
        <a href="{{ route('diplomacy.index') }}" class="gc-desktop-theater-link inline-block mt-3">{{ __('Open diplomacy') }}</a>
    @else
        <x-empty-state :title="__('No registry')" :body="__('Complete onboarding to register your command.')" icon="◉" />
    @endif
</section>
