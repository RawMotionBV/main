<x-admin-layout>
    <x-slot name="header">
        @include('admin.partials.page-header', ['title' => __('Battle #:id', ['id' => $battle->id])])
    </x-slot>

    <div class="grid gap-6 xl:grid-cols-[1fr_1fr]">
        <section class="gc-panel gc-panel-body">
            <h2 class="gc-section-title">{{ __('Rendered summary') }}</h2>
            <ul class="mt-3 space-y-1 text-sm text-gc-secondary">
                @foreach ($summaryLines as $line)
                    <li>{{ $line }}</li>
                @endforeach
            </ul>

            <h2 class="gc-section-title text-base mt-8">{{ __('Score ledger') }}</h2>
            <pre class="text-xs mt-2 p-3 bg-black/30 rounded overflow-x-auto">{{ json_encode($scoreEvents->map(fn ($e) => [
                'user' => $e->playerRoundScore?->user?->name,
                'delta' => $e->delta,
                'reason' => $e->reason,
                'meta' => $e->meta,
            ])->values(), JSON_PRETTY_PRINT) }}</pre>
        </section>

        <section class="space-y-6">
            <div class="gc-panel gc-panel-body">
                <h2 class="gc-section-title">{{ __('Factors (raw JSON)') }}</h2>
                <pre class="text-xs mt-2 p-3 bg-black/30 rounded overflow-x-auto max-h-64">{{ json_encode($log->factors->mapWithKeys(fn ($f) => [$f->factor_key => $f->meta])->all(), JSON_PRETTY_PRINT) }}</pre>
            </div>

            <div class="gc-panel gc-panel-body">
                <h2 class="gc-section-title">{{ __('Events (raw JSON)') }}</h2>
                <pre class="text-xs mt-2 p-3 bg-black/30 rounded overflow-x-auto max-h-96">{{ json_encode($log->events->map(fn ($e) => [
                    'sequence' => $e->sequence,
                    'type' => $e->event_type->value,
                    'payload' => $e->payload,
                ])->values(), JSON_PRETTY_PRINT) }}</pre>
            </div>

            <div class="gc-panel gc-panel-body">
                <h2 class="gc-section-title">{{ __('Snapshots') }}</h2>
                <pre class="text-xs mt-2 p-3 bg-black/30 rounded overflow-x-auto">{{ json_encode($log->battle_snapshots, JSON_PRETTY_PRINT) }}</pre>
            </div>
        </section>
    </div>

    <div class="mt-6">
        <a href="{{ route('admin.battles.index') }}" class="text-gc-accent hover:underline">{{ __('Back to battle logs') }}</a>
    </div>
</x-admin-layout>
