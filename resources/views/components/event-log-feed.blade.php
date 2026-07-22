@props(['events', 'highlightCategories' => ['fleet', 'system', 'mission', 'progression', 'sector', 'diplomacy', 'combat', 'retention', 'reward']])

@if ($events->isEmpty())
    <x-empty-state
        :title="__('No signals on the wire')"
        :body="__('Operations will appear here as you mine, travel, fight and negotiate.')"
        icon="📡"
    />
@else
    <ul {{ $attributes->merge(['class' => 'gc-log-feed pr-1']) }}>
        @foreach ($events as $event)
            <li @class([
                'gc-log-entry',
                'gc-log-entry--highlight' => in_array($event->category, $highlightCategories, true),
            ])>
                <div class="gc-log-entry__head">
                    <span class="gc-log-entry__time">{{ $event->happened_at->format('H:i') }}</span>
                    <span class="gc-log-cat">{{ $event->category }}</span>
                    <span class="gc-log-entry__title">{{ $event->title }}</span>
                </div>
                <p class="gc-log-entry__body">{{ $event->body }}</p>
            </li>
        @endforeach
    </ul>
@endif
