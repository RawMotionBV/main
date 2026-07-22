<x-admin-layout>
    <x-slot name="header">
        @include('admin.partials.page-header', ['title' => __('Battle logs')])
    </x-slot>

    <section class="gc-panel gc-panel-body">
        @if ($battles->isEmpty())
            <p class="text-sm text-gc-muted">{{ __('No resolved battles.') }}</p>
        @else
            <div class="overflow-x-auto">
                <table class="gc-admin-table w-full text-sm">
                    <thead>
                        <tr>
                            <th>{{ __('ID') }}</th>
                            <th>{{ __('Round') }}</th>
                            <th>{{ __('Winner') }}</th>
                            <th>{{ __('Resolved') }}</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($battles as $battle)
                            <tr>
                                <td>{{ $battle->id }}</td>
                                <td>{{ $battle->gameRound?->name ?? '—' }}</td>
                                <td>{{ $battle->battleLog?->winner_side?->value ?? $battle->winner_side?->value ?? '—' }}</td>
                                <td>{{ $battle->resolved_at?->format('Y-m-d H:i') }}</td>
                                <td>
                                    <a href="{{ route('admin.battles.show', $battle) }}" class="text-gc-accent hover:underline">{{ __('Inspect') }}</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mt-4">{{ $battles->links() }}</div>
        @endif
    </section>
</x-admin-layout>
