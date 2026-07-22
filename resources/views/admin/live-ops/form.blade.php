<x-admin-layout>
    <x-slot name="header">
        @include('admin.partials.page-header', ['title' => $item->exists ? __('Edit calendar item') : __('New calendar item')])
    </x-slot>
    <div class="gc-panel gc-panel-body max-w-2xl">
        <form method="POST" action="{{ $item->exists ? route('admin.live-ops.update', $item) : route('admin.live-ops.store') }}" class="space-y-3">
            @csrf
            @if ($item->exists)
                @method('PUT')
            @endif

            @include('admin.partials.field', ['label' => __('Title'), 'name' => 'title', 'value' => $item->title, 'required' => true])
            @include('admin.partials.field', ['label' => __('Slug (optional)'), 'name' => 'slug', 'value' => $item->slug])

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="gc-label-tactical block mb-1">{{ __('Type') }}</label>
                    <select name="type" class="gc-admin-input w-full">
                        @foreach ($types as $type)
                            <option value="{{ $type->value }}" @selected(old('type', request('type', $item->type?->value)) === $type->value)>{{ $type->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="gc-label-tactical block mb-1">{{ __('Status') }}</label>
                    <select name="status" class="gc-admin-input w-full">
                        @foreach ($statuses as $status)
                            <option value="{{ $status->value }}" @selected(old('status', $item->status?->value) === $status->value)>{{ $status->label() }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-4">
                @include('admin.partials.field', [
                    'label' => __('Start'),
                    'name' => 'start_at',
                    'type' => 'datetime-local',
                    'value' => old('start_at', request('start_at', $item->start_at?->format('Y-m-d\TH:i'))),
                    'required' => true,
                ])
                @include('admin.partials.field', [
                    'label' => __('End (optional)'),
                    'name' => 'end_at',
                    'type' => 'datetime-local',
                    'value' => old('end_at', $item->end_at?->format('Y-m-d\TH:i')),
                ])
            </div>

            @include('admin.partials.field', ['label' => __('Description'), 'name' => 'description', 'type' => 'textarea', 'value' => $item->description])
            @include('admin.partials.field', ['label' => __('Internal notes'), 'name' => 'internal_notes', 'type' => 'textarea', 'value' => $item->internal_notes])
            @include('admin.partials.field', ['label' => __('Staff-only (internal)'), 'name' => 'is_internal', 'type' => 'checkbox', 'value' => $item->is_internal])

            @isset($linkOptions['gameRounds'])
                <div>
                    <label class="gc-label-tactical block mb-1">{{ __('Game round') }}</label>
                    <select name="game_round_id" class="gc-admin-input w-full">
                        <option value="">{{ __('None') }}</option>
                        @foreach ($linkOptions['gameRounds'] as $round)
                            <option value="{{ $round->id }}" @selected((string) old('game_round_id', request('game_round_id', $item->game_round_id)) === (string) $round->id)>
                                #{{ $round->sequence }} {{ $round->name }} ({{ $round->start_at?->format('Y-m-d') }})
                            </option>
                        @endforeach
                    </select>
                </div>
            @endisset

            @isset($linkOptions['changelogReleases'])
                <div>
                    <label class="gc-label-tactical block mb-1">{{ __('Changelog release') }}</label>
                    <select name="changelog_release_id" class="gc-admin-input w-full">
                        <option value="">{{ __('None') }}</option>
                        @foreach ($linkOptions['changelogReleases'] as $release)
                            <option value="{{ $release->id }}" @selected((string) old('changelog_release_id', $item->changelog_release_id) === (string) $release->id)>{{ $release->title }}</option>
                        @endforeach
                    </select>
                </div>
            @endisset

            @isset($linkOptions['messageCampaigns'])
                <div>
                    <label class="gc-label-tactical block mb-1">{{ __('Message campaign') }}</label>
                    <select name="message_campaign_id" class="gc-admin-input w-full">
                        <option value="">{{ __('None') }}</option>
                        @foreach ($linkOptions['messageCampaigns'] as $campaign)
                            <option value="{{ $campaign->id }}" @selected((string) old('message_campaign_id', $item->message_campaign_id) === (string) $campaign->id)>{{ $campaign->title }}</option>
                        @endforeach
                    </select>
                </div>
            @endisset

            @isset($linkOptions['worldEvents'])
                <div>
                    <label class="gc-label-tactical block mb-1">{{ __('World event template') }}</label>
                    <select name="world_event_id" class="gc-admin-input w-full">
                        <option value="">{{ __('None') }}</option>
                        @foreach ($linkOptions['worldEvents'] as $event)
                            <option value="{{ $event->id }}" @selected((string) old('world_event_id', $item->world_event_id) === (string) $event->id)>{{ $event->title }}</option>
                        @endforeach
                    </select>
                </div>
            @endisset

            <div class="flex gap-3 pt-2">
                <button class="gc-admin-btn gc-admin-btn--primary">{{ __('Save') }}</button>
                <a href="{{ route('admin.live-ops.index') }}" class="gc-admin-btn">{{ __('Cancel') }}</a>
            </div>
        </form>

        @if ($item->exists)
            <form method="POST" action="{{ route('admin.live-ops.destroy', $item) }}" class="mt-8 pt-6 border-t border-gc-border" onsubmit="return confirm(@json(__('Delete this calendar item?')))">
                @csrf
                @method('DELETE')
                <button type="submit" class="gc-admin-btn text-red-400">{{ __('Delete') }}</button>
            </form>
        @endif
    </div>
</x-admin-layout>
