@php
    use App\Support\CommanderSystemsNav;

    $unreadInboxCount = $unreadInboxCount ?? 0;
    $systems = CommanderSystemsNav::items($unreadInboxCount);
@endphp

<nav {{ $attributes->merge(['class' => 'gc-systems-bar']) }} aria-label="{{ __('Commander services') }}">
    <div class="gc-systems-bar__scroll">
        @foreach ($systems as $system)
            <a
                href="{{ $system['url'] }}"
                @class([
                    'gc-systems-bar__link',
                    'gc-systems-bar__link--active' => CommanderSystemsNav::isActive($system['routes']),
                ])
            >
                <span class="gc-systems-bar__label">{{ $system['label'] }}</span>
                @if ($system['badge'])
                    <span class="gc-systems-bar__badge gc-data" aria-label="{{ __('Unread') }}">{{ $system['badge'] }}</span>
                @endif
            </a>
        @endforeach
    </div>
</nav>
