<x-commander-layout>
    <x-slot name="header">
        <x-commander-page-header
            :title="__('Support tickets')"
            :subtitle="__('Track bug reports, help requests, and feedback you have submitted.')"
        />
    </x-slot>

    <div class="gc-page-wrap space-y-4 pb-24">
        @if (session('status'))
            <p class="gc-flash gc-flash--success">{{ session('status') }}</p>
        @endif

        <div class="flex flex-wrap gap-2 items-center justify-between">
            <p class="text-sm text-gc-muted">{{ __('Need help? Open a ticket or browse the help center first.') }}</p>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('help.index') }}" class="gc-admin-btn text-xs">{{ __('Help center') }}</a>
                <a href="{{ route('support.create') }}" class="gc-admin-btn gc-admin-btn--primary text-xs">{{ __('New ticket') }}</a>
            </div>
        </div>

        @if ($tickets->isEmpty())
            <section class="gc-panel gc-panel-body text-sm text-gc-muted">
                <p>{{ __('You have not submitted any tickets yet.') }}</p>
                <a href="{{ route('support.create') }}" class="gc-admin-btn gc-admin-btn--primary text-xs mt-3 inline-block">{{ __('Submit a ticket') }}</a>
            </section>
        @else
            <ul class="space-y-3">
                @foreach ($tickets as $ticket)
                    <li class="gc-panel gc-panel-compact">
                        <div class="flex flex-wrap justify-between gap-2 items-start">
                            <div>
                                <p class="font-tactical text-sm text-gc-text">#{{ $ticket->id }} · {{ $ticket->subject }}</p>
                                <p class="font-mono text-[11px] text-gc-muted mt-1">
                                    {{ strtoupper($ticket->type) }}
                                    · {{ $ticket->category }}
                                    · {{ $ticket->status }}
                                    · {{ $ticket->created_at?->format('M j, H:i') }} UTC
                                </p>
                            </div>
                            <span class="gc-badge text-[10px]">{{ $ticket->priority }}</span>
                        </div>
                    </li>
                @endforeach
            </ul>

            <div class="mt-4">
                {{ $tickets->links() }}
            </div>
        @endif
    </div>
</x-commander-layout>
