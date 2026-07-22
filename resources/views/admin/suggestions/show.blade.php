<x-admin-layout>
    <x-slot name="header">
        @include('admin.partials.page-header', ['title' => __('Suggestion #:id', ['id' => $suggestion->id])])
    </x-slot>

    @if (session('status'))
        <div class="gc-panel gc-panel-body mb-6 border-l-2 border-gc-accent">
            <p class="text-sm text-gc-accent">{{ session('status') }}</p>
        </div>
    @endif

    <div class="grid gap-6 xl:grid-cols-[1.2fr_0.8fr]">
        <section class="gc-panel gc-panel-body">
            <h2 class="gc-section-title">{{ $suggestion->title }}</h2>
            @if ($suggestion->summary)
                <p class="text-sm text-gc-secondary mt-2">{{ $suggestion->summary }}</p>
            @endif
            <p class="text-sm text-gc-secondary mt-4 whitespace-pre-wrap">{{ $suggestion->description }}</p>

            <dl class="grid md:grid-cols-2 gap-3 text-sm mt-6 gc-data">
                <div><dt class="text-gc-muted text-xs">{{ __('Player') }}</dt><dd>{{ $suggestion->user?->name ?? '—' }} @if($suggestion->user?->email)<span class="text-gc-muted">· {{ $suggestion->user->email }}</span>@endif</dd></div>
                <div><dt class="text-gc-muted text-xs">{{ __('Votes') }}</dt><dd>{{ $suggestion->vote_count }}</dd></div>
                <div><dt class="text-gc-muted text-xs">{{ __('Slug') }}</dt><dd><a href="{{ route('suggestions.show', $suggestion) }}" class="text-gc-accent" target="_blank" rel="noopener">{{ $suggestion->slug }}</a></dd></div>
                @if ($suggestion->duplicateOf)
                    <div><dt class="text-gc-muted text-xs">{{ __('Merged into') }}</dt><dd><a href="{{ route('admin.suggestions.show', $suggestion->duplicateOf) }}" class="text-gc-accent">{{ $suggestion->duplicateOf->title }}</a></dd></div>
                @endif
            </dl>
        </section>

        <aside class="space-y-6">
            @can(\App\Support\AdminPermission::SUGGESTIONS_MANAGE)
                <section class="gc-panel gc-panel-body">
                    <h2 class="gc-section-title">{{ __('Manage suggestion') }}</h2>
                    <form method="POST" action="{{ route('admin.suggestions.update', $suggestion) }}" class="space-y-4 mt-3">
                        @csrf
                        @method('PUT')

                        <label class="space-y-1 block">
                            <span class="gc-label-tactical block">{{ __('Status') }}</span>
                            <select name="status" class="gc-admin-input w-full">
                                @foreach ($statuses as $status)
                                    <option value="{{ $status }}" @selected(old('status', $suggestion->status) === $status)>{{ ucfirst(str_replace('_', ' ', $status)) }}</option>
                                @endforeach
                            </select>
                        </label>

                        <label class="space-y-1 block">
                            <span class="gc-label-tactical block">{{ __('Category') }}</span>
                            <select name="category" class="gc-admin-input w-full">
                                @foreach ($categories as $category)
                                    <option value="{{ $category }}" @selected(old('category', $suggestion->category) === $category)>{{ ucfirst(str_replace('_', ' ', $category)) }}</option>
                                @endforeach
                            </select>
                        </label>

                        <label class="space-y-1 block">
                            <span class="gc-label-tactical block">{{ __('Visibility') }}</span>
                            <select name="visibility" class="gc-admin-input w-full">
                                @foreach ($visibilities as $visibility)
                                    <option value="{{ $visibility }}" @selected(old('visibility', $suggestion->visibility) === $visibility)>{{ ucfirst($visibility) }}</option>
                                @endforeach
                            </select>
                        </label>

                        <label class="space-y-1 block">
                            <span class="gc-label-tactical block">{{ __('Admin priority (1–5)') }}</span>
                            <input type="number" name="admin_priority" min="1" max="5" value="{{ old('admin_priority', $suggestion->admin_priority) }}" class="gc-admin-input w-full">
                        </label>

                        <label class="space-y-1 block">
                            <span class="gc-label-tactical block">{{ __('Merge into (duplicate of)') }}</span>
                            <select name="duplicate_of_id" class="gc-admin-input w-full">
                                <option value="">{{ __('None') }}</option>
                                @foreach ($mergeTargets as $target)
                                    <option value="{{ $target->id }}" @selected((int) old('duplicate_of_id', $suggestion->duplicate_of_id) === $target->id)>#{{ $target->id }} · {{ $target->title }} ({{ $target->vote_count }} {{ __('votes') }})</option>
                                @endforeach
                            </select>
                            <p class="text-xs text-gc-muted">{{ __('Setting a canonical suggestion forces status to duplicate.') }}</p>
                        </label>

                        <label class="space-y-1 block">
                            <span class="gc-label-tactical block">{{ __('Admin notes') }}</span>
                            <textarea name="admin_notes" rows="5" class="gc-admin-input w-full">{{ old('admin_notes', $suggestion->admin_notes) }}</textarea>
                            <p class="text-xs text-gc-muted">{{ __('Shown to players when a suggestion is declined.') }}</p>
                        </label>

                        <button type="submit" class="gc-admin-btn gc-admin-btn--primary w-full">{{ __('Save changes') }}</button>
                    </form>

                    @if ($suggestion->visibility !== 'hidden')
                        <form method="POST" action="{{ route('admin.suggestions.hide', $suggestion) }}" class="mt-4">
                            @csrf
                            <button type="submit" class="gc-admin-btn w-full text-gc-warning">{{ __('Hide from players') }}</button>
                        </form>
                    @endif
                </section>
            @endcan
        </aside>
    </div>
</x-admin-layout>
