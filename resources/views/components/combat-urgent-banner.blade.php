@if (!empty($combatUrgentAlert))
    <div class="gc-page-wrap pt-2">
        <div class="gc-panel gc-panel-body border-l-4 border-amber-400 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <p class="gc-label-tactical text-amber-300">{{ __('Urgent — under attack') }}</p>
                <p class="text-sm text-gc-secondary mt-1">
                    {{ __('Battle #:id requires your attention. Open the war board or inbox report.', ['id' => $combatUrgentAlert->battle_id]) }}
                </p>
            </div>
            <div class="flex flex-wrap gap-2 shrink-0">
                <a href="{{ route('war.show', $combatUrgentAlert->battle_id) }}" class="gc-admin-btn">{{ __('Open battle') }}</a>
                <form method="POST" action="{{ route('inbox.combat-alert.dismiss', $combatUrgentAlert) }}">
                    @csrf
                    <button type="submit" class="gc-admin-btn gc-admin-btn--ghost">{{ __('Dismiss banner') }}</button>
                </form>
            </div>
        </div>
    </div>
@endif
