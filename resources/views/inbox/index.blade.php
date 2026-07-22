<x-commander-layout>
    <x-slot name="header">
        <x-commander-page-header
            :title="__('Command inbox')"
            :subtitle="__('Persistent announcements, support updates, reward messages, and battle reports.')"
        />
    </x-slot>

    <div class="gc-page-wrap space-y-6">
        @if (session('status'))
            <div class="gc-panel gc-panel-body border-l-2 border-gc-accent">
                <p class="text-sm text-gc-accent">{{ session('status') }}</p>
            </div>
        @endif

        <nav class="flex flex-wrap gap-2 text-sm" aria-label="{{ __('Inbox filters') }}">
            <a href="{{ route('inbox.index') }}"
               @class(['gc-admin-btn', 'opacity-60' => ($activeTab ?? 'all') !== 'all'])>{{ __('All messages') }}</a>
            <a href="{{ route('inbox.index', ['tab' => 'battle']) }}"
               @class(['gc-admin-btn', 'opacity-60' => ($activeTab ?? 'all') !== 'battle'])>
                {{ __('Battle reports') }}
                @if (($unreadBattleCount ?? 0) > 0)
                    <span class="gc-data text-gc-accent ml-1">({{ $unreadBattleCount }})</span>
                @endif
            </a>
            @if (($activeTab ?? '') === 'battle' && ($unreadBattleCount ?? 0) > 0)
                <form method="POST" action="{{ route('inbox.battle.mark-all-read') }}" class="inline">
                    @csrf
                    <button type="submit" class="gc-admin-btn gc-admin-btn--ghost">{{ __('Mark all battle reports read') }}</button>
                </form>
            @endif
        </nav>

        @if (($activeTab ?? 'all') === 'all')
            <form method="GET" action="{{ route('inbox.index') }}" class="gc-panel gc-panel-body flex flex-wrap gap-3 items-end text-sm">
                <label class="space-y-1">
                    <span class="gc-label-tactical block">{{ __('Category') }}</span>
                    <select name="category" class="gc-admin-input">
                        <option value="">{{ __('All messages') }}</option>
                        @foreach (\App\Services\Messaging\MessageCatalog::categories() as $category)
                            <option value="{{ $category }}" @selected(($selectedCategory ?? '') === $category)>{{ ucfirst(str_replace('_', ' ', $category)) }}</option>
                        @endforeach
                    </select>
                </label>
                <button type="submit" class="gc-admin-btn">{{ __('Filter') }}</button>
            </form>
        @endif

        <section class="gc-panel gc-panel-body">
            <h2 class="gc-section-title">{{ ($activeTab ?? '') === 'battle' ? __('Battle reports') : __('Messages') }}</h2>
            <div class="space-y-3 mt-3">
                @forelse ($messages as $message)
                    <a href="{{ route('inbox.show', $message) }}" class="block border border-gc-border rounded p-4 hover:border-gc-accent/60">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2 text-xs">
                                    <span class="gc-label-tactical">{{ strtoupper(str_replace('_', ' ', $message->category)) }}</span>
                                    @if ($message->combat_alert_type)
                                        <span class="text-gc-muted">{{ str_replace('_', ' ', $message->combat_alert_type) }}</span>
                                    @endif
                                    @if ($message->is_urgent)
                                        <span class="text-amber-300">{{ __('Urgent') }}</span>
                                    @endif
                                    @if ($message->read_at === null)
                                        <span class="text-gc-accent">{{ __('Unread') }}</span>
                                    @endif
                                </div>
                                <h3 class="font-tactical text-lg mt-1">{{ $message->title }}</h3>
                                <p class="text-sm text-gc-secondary mt-2">{{ \Illuminate\Support\Str::limit($message->body, 180) }}</p>
                            </div>
                            <div class="text-right text-xs text-gc-muted shrink-0">
                                <p>{{ $message->created_at->format('Y-m-d') }}</p>
                                <p class="gc-data mt-1">{{ $message->created_at->format('H:i') }}</p>
                            </div>
                        </div>
                    </a>
                @empty
                    <p class="text-sm text-gc-muted">{{ __('No messages yet.') }}</p>
                @endforelse
            </div>
            <div class="mt-4">{{ $messages->links() }}</div>
        </section>
    </div>
</x-commander-layout>
