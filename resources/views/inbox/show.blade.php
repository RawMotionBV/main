<x-commander-layout>
    <x-slot name="header">
        <x-commander-page-header
            :title="$message->title"
            :subtitle="__('Inbox message')"
        />
    </x-slot>

    <div class="gc-page-wrap space-y-6">
        <section class="gc-panel gc-panel-body max-w-4xl">
            <div class="flex flex-wrap gap-3 text-xs mb-3">
                <span class="gc-label-tactical">{{ strtoupper($message->category) }}</span>
                @if ($message->is_urgent)
                    <span class="text-amber-300">{{ __('Urgent') }}</span>
                @endif
                <span class="text-gc-muted">{{ $message->created_at->format('Y-m-d H:i') }}</span>
                @if ($message->gameRound)
                    <span class="text-gc-muted">{{ __('Round: :name', ['name' => $message->gameRound->name]) }}</span>
                @endif
            </div>

            <div class="prose prose-invert max-w-none">
                <p class="text-sm text-gc-secondary whitespace-pre-line">{{ $message->body }}</p>
            </div>

            @if ($message->battle_id)
                <p class="mt-4">
                    <a href="{{ route('battles.show', $message->battle_id) }}" class="text-gc-cyan hover:underline">{{ __('Open full battle report') }}</a>
                </p>
            @endif

            @if ($message->read_at === null)
                <form method="POST" action="{{ route('inbox.read', $message) }}" class="mt-5">
                    @csrf
                    <button type="submit" class="gc-admin-btn">{{ __('Mark as read') }}</button>
                </form>
            @endif

            <div class="mt-6">
                <a href="{{ route('inbox.index') }}" class="text-gc-accent hover:underline">{{ __('Back to inbox') }}</a>
            </div>
        </section>
    </div>
</x-commander-layout>
