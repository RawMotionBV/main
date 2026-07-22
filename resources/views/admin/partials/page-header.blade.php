@props(['title', 'action' => null])

<header class="border-b border-gc-border bg-gc-s1/80 px-4 lg:px-8 py-4">
    <div class="flex flex-wrap items-center justify-between gap-3 max-w-6xl">
        <h1 class="gc-heading-page text-xl">{{ $title }}</h1>
        @if ($action)
            <div>{!! $action !!}</div>
        @endif
    </div>
</header>
