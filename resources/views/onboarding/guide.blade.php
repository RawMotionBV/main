<x-commander-layout>
    <x-slot name="header">
        <header class="sticky top-0 z-10 border-b border-gc-border/80 bg-gc-bg backdrop-blur-md">
            <div class="gc-page-wrap py-4">
                <p class="font-mono text-[10px] uppercase tracking-[0.35em] text-gc-muted mb-1">{{ __('Training') }}</p>
                <h1 class="text-xl font-semibold text-gc-text">{{ __('Command loop reference') }}</h1>
                <p class="font-mono text-xs text-gc-muted mt-1 leading-relaxed">
                    {{ __('Short reminders for the core loop. This page does not change your training progress.') }}
                </p>
            </div>
        </header>
    </x-slot>

    <div class="gc-page-wrap space-y-4 pt-4 pb-8">
        @if ($onboardingActive)
            <p class="gc-flash gc-flash--warning">
                {{ __('Guided training is still in progress on Command. Finish or skip there to earn the commendation bonus.') }}
            </p>
        @endif

        <ol class="space-y-3">
            @foreach ($steps as $index => $step)
                <li class="gc-panel gc-panel-compact">
                    <p class="font-mono text-[10px] text-gc-cyan/80 uppercase">{{ __('Step :n', ['n' => $index + 1]) }}</p>
                    <p class="font-medium text-sm text-gc-text mt-1">{{ $step['title'] }}</p>
                    <p class="font-mono text-xs text-gc-muted mt-1 leading-relaxed">{{ $step['body'] }}</p>
                </li>
            @endforeach
        </ol>

        <a href="{{ route('dashboard') }}" class="gc-btn-primary w-full text-center block">
            {{ __('Return to Command') }}
        </a>
    </div>
</x-commander-layout>
