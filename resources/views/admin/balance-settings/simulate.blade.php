<x-admin-layout>
    <x-slot name="header">
        @include('admin.partials.page-header', [
            'title' => __('Fleet strike simulator'),
        ])
    </x-slot>

    <p class="text-sm text-gc-muted mb-4">
        <a href="{{ route('admin.balance-settings.index') }}" class="text-gc-accent hover:underline">{{ __('← Back to balance knobs') }}</a>
    </p>

    <form method="POST" action="{{ route('admin.balance-settings.simulate') }}" class="gc-panel gc-panel-body max-w-xl space-y-4 mb-6">
        @csrf
        <div>
            <label class="gc-label-tactical text-gc-secondary" for="attacker_power">{{ __('Attacker power') }}</label>
            <input type="number" id="attacker_power" name="attacker_power" min="1" class="gc-admin-input w-full mt-1"
                   value="{{ old('attacker_power', $input['attacker_power'] ?? 500) }}">
        </div>
        <div>
            <label class="gc-label-tactical text-gc-secondary" for="defender_power">{{ __('Defender power') }}</label>
            <input type="number" id="defender_power" name="defender_power" min="1" class="gc-admin-input w-full mt-1"
                   value="{{ old('defender_power', $input['defender_power'] ?? 400) }}">
        </div>
        <div>
            <label class="gc-label-tactical text-gc-secondary" for="iterations">{{ __('Monte Carlo iterations') }}</label>
            <input type="number" id="iterations" name="iterations" min="1" max="500" class="gc-admin-input w-full mt-1"
                   value="{{ old('iterations', $input['iterations'] ?? 50) }}">
        </div>
        <div>
            <label class="gc-label-tactical text-gc-secondary" for="override_victory_ratio">{{ __('Preview victory ratio override (optional)') }}</label>
            <input type="text" id="override_victory_ratio" name="override_victory_ratio" class="gc-admin-input w-full mt-1"
                   placeholder="1.02"
                   value="{{ old('override_victory_ratio', $input['override_victory_ratio'] ?? '') }}">
        </div>
        <button type="submit" class="gc-admin-btn gc-admin-btn--primary">{{ __('Run simulation') }}</button>
    </form>

    @if ($result !== null)
        <section class="gc-panel gc-panel-body space-y-4">
            <h2 class="gc-section-title">{{ __('Sample outcome') }}</h2>
            <pre class="text-xs font-mono text-gc-muted overflow-x-auto">{{ json_encode($result['sample'], JSON_PRETTY_PRINT) }}</pre>

            <h2 class="gc-section-title">{{ __('Aggregate ( :n runs )', ['n' => $result['aggregate']['iterations']]) }}</h2>
            <ul class="text-sm space-y-1">
                <li>{{ __('Win rate') }}: {{ number_format($result['aggregate']['win_rate'] * 100, 1) }}%</li>
                <li>{{ __('Wins / losses / draws') }}: {{ $result['aggregate']['wins'] }} / {{ $result['aggregate']['losses'] }} / {{ $result['aggregate']['draws'] }}</li>
                <li>{{ __('Avg attacker loss fraction') }}: {{ $result['aggregate']['avg_attacker_loss_fraction'] }}</li>
                <li>{{ __('Avg defender loss fraction') }}: {{ $result['aggregate']['avg_defender_loss_fraction'] }}</li>
            </ul>
        </section>
    @endif
</x-admin-layout>
