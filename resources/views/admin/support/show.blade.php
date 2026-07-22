<x-admin-layout>
    <x-slot name="header">
        @include('admin.partials.page-header', ['title' => __('Ticket #:id', ['id' => $ticket->id])])
    </x-slot>

    @if (session('status'))
        <div class="gc-panel gc-panel-body mb-6 border-l-2 border-gc-accent">
            <p class="text-sm text-gc-accent">{{ session('status') }}</p>
        </div>
    @endif

    <div class="grid gap-6 xl:grid-cols-[1.2fr_0.8fr]">
        <section class="gc-panel gc-panel-body">
            <h2 class="gc-section-title">{{ $ticket->subject }}</h2>
            <p class="text-sm text-gc-secondary mt-2">{{ $ticket->message }}</p>

            <dl class="grid md:grid-cols-2 gap-3 text-sm mt-5 gc-data">
                <div><dt class="text-gc-muted text-xs">{{ __('Player') }}</dt><dd>{{ $ticket->user?->name ?? __('Unknown') }} @if($ticket->user?->email) <span class="text-gc-muted">· {{ $ticket->user->email }}</span> @endif</dd></div>
                <div><dt class="text-gc-muted text-xs">{{ __('Round') }}</dt><dd>{{ $ticket->gameRound?->name ?? '—' }}</dd></div>
                <div><dt class="text-gc-muted text-xs">{{ __('Type') }}</dt><dd>{{ ucfirst($ticket->type) }}</dd></div>
                <div><dt class="text-gc-muted text-xs">{{ __('Category') }}</dt><dd>{{ ucfirst(str_replace('_', ' ', $ticket->category)) }}</dd></div>
                <div><dt class="text-gc-muted text-xs">{{ __('Priority') }}</dt><dd>{{ ucfirst($ticket->priority) }}</dd></div>
                <div><dt class="text-gc-muted text-xs">{{ __('Status') }}</dt><dd>{{ ucfirst(str_replace('_', ' ', $ticket->status)) }}</dd></div>
            </dl>

            <h3 class="gc-section-title text-base mt-8">{{ __('Timeline') }}</h3>
            <div class="space-y-3 mt-3">
                @foreach ($ticket->updates as $update)
                    <div class="border border-gc-border rounded p-3 text-sm">
                        <div class="flex justify-between gap-3 text-xs text-gc-muted">
                            <span>
                                {{ $update->is_internal ? __('Admin internal update') : __('Player submission') }}
                                @if ($update->user)
                                    · {{ $update->user->name }}
                                @endif
                            </span>
                            <span>{{ $update->created_at->format('Y-m-d H:i') }}</span>
                        </div>
                        @if ($update->old_status || $update->new_status)
                            <p class="text-xs text-gc-accent mt-2">
                                {{ __('Status: :old -> :new', ['old' => $update->old_status ?: '—', 'new' => $update->new_status ?: '—']) }}
                            </p>
                        @endif
                        @if ($update->message)
                            <p class="mt-2 text-gc-secondary">{{ $update->message }}</p>
                        @endif
                    </div>
                @endforeach
            </div>
        </section>

        <aside class="space-y-6">
            <section class="gc-panel gc-panel-body">
                <h2 class="gc-section-title">{{ __('Manage ticket') }}</h2>
                <form method="POST" action="{{ route('admin.support.update', $ticket) }}" class="space-y-4 mt-3">
                    @csrf
                    @method('PUT')

                    <label class="space-y-1 block">
                        <span class="gc-label-tactical block">{{ __('Status') }}</span>
                        <select name="status" class="gc-admin-input w-full">
                            @foreach ($statuses as $status)
                                <option value="{{ $status }}" @selected(old('status', $ticket->status) === $status)>{{ ucfirst(str_replace('_', ' ', $status)) }}</option>
                            @endforeach
                        </select>
                    </label>

                    <label class="space-y-1 block">
                        <span class="gc-label-tactical block">{{ __('Priority') }}</span>
                        <select name="priority" class="gc-admin-input w-full">
                            @foreach ($priorities as $priority)
                                <option value="{{ $priority }}" @selected(old('priority', $ticket->priority) === $priority)>{{ ucfirst($priority) }}</option>
                            @endforeach
                        </select>
                    </label>

                    <label class="space-y-1 block">
                        <span class="gc-label-tactical block">{{ __('Category') }}</span>
                        <select name="category" class="gc-admin-input w-full">
                            @foreach ($categories as $category)
                                <option value="{{ $category }}" @selected(old('category', $ticket->category) === $category)>{{ ucfirst(str_replace('_', ' ', $category)) }}</option>
                            @endforeach
                        </select>
                    </label>

                    <label class="space-y-1 block">
                        <span class="gc-label-tactical block">{{ __('Game area') }}</span>
                        <select name="game_area" class="gc-admin-input w-full">
                            <option value="">{{ __('Not set') }}</option>
                            @foreach ($gameAreas as $area)
                                <option value="{{ $area }}" @selected(old('game_area', $ticket->game_area) === $area)>{{ ucfirst(str_replace('_', ' ', $area)) }}</option>
                            @endforeach
                        </select>
                    </label>

                    <label class="space-y-1 block">
                        <span class="gc-label-tactical block">{{ __('Assigned admin') }}</span>
                        <select name="assigned_admin_user_id" class="gc-admin-input w-full">
                            <option value="">{{ __('Unassigned') }}</option>
                            @foreach ($admins as $admin)
                                <option value="{{ $admin->id }}" @selected((string) old('assigned_admin_user_id', $ticket->assigned_admin_user_id) === (string) $admin->id)>{{ $admin->name }}</option>
                            @endforeach
                        </select>
                    </label>

                    <label class="space-y-1 block">
                        <span class="gc-label-tactical block">{{ __('Internal note') }}</span>
                        <textarea name="internal_note" rows="5" class="gc-admin-input w-full">{{ old('internal_note') }}</textarea>
                        <p class="text-xs text-gc-muted">{{ __('Internal only. Not shown to players.') }}</p>
                    </label>

                    <button type="submit" class="gc-admin-btn gc-admin-btn--primary">{{ __('Save changes') }}</button>
                </form>
            </section>
        </aside>
    </div>
</x-admin-layout>
