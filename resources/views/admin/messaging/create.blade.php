<x-admin-layout>
    <x-slot name="header">
        @include('admin.partials.page-header', ['title' => __('Send player message')])
    </x-slot>

    <p class="text-xs text-gc-muted mb-4 max-w-3xl">
        {{ __('Version one sends immediately into the in-game inbox. Use this for round updates, maintenance notices, reward mail, event reminders, and support-style communications.') }}
    </p>

    <form method="POST" action="{{ route('admin.messaging.store') }}" class="gc-panel gc-panel-body max-w-4xl space-y-5">
        @csrf

        <div class="grid md:grid-cols-2 gap-4">
            <label class="space-y-1">
                <span class="gc-label-tactical block">{{ __('Category') }}</span>
                <select name="category" class="gc-admin-input">
                    @foreach ($categories as $category)
                        <option value="{{ $category }}" @selected(old('category', 'announcement') === $category)>{{ ucfirst($category) }}</option>
                    @endforeach
                </select>
            </label>
            <label class="space-y-1">
                <span class="gc-label-tactical block">{{ __('Audience') }}</span>
                <select name="audience_type" class="gc-admin-input" id="audience_type">
                    @foreach ($audienceTypes as $audienceType)
                        <option value="{{ $audienceType }}" @selected(old('audience_type', 'all_players') === $audienceType)>{{ ucfirst(str_replace('_', ' ', $audienceType)) }}</option>
                    @endforeach
                </select>
            </label>
        </div>

        <label class="space-y-1 block @if(old('audience_type') !== 'specific_users') hidden @endif" id="specific_users_wrap">
            <span class="gc-label-tactical block">{{ __('Specific users') }}</span>
            <textarea name="specific_users" rows="3" class="gc-admin-input w-full" placeholder="{{ __('Enter user IDs or emails separated by commas or spaces') }}">{{ old('specific_users') }}</textarea>
            <p class="text-xs text-gc-muted">{{ __('Useful for direct replies, reward mail, or test announcements.') }}</p>
        </label>

        @if ($activeRound)
            <p class="text-xs text-gc-muted">{{ __('Current active round is available for "current round participants" targeting: :name', ['name' => $activeRound->name]) }}</p>
        @endif

        <label class="space-y-1 block">
            <span class="gc-label-tactical block">{{ __('Title') }}</span>
            <input type="text" name="title" value="{{ old('title') }}" class="gc-admin-input w-full" maxlength="255" required>
        </label>

        <label class="space-y-1 block">
            <span class="gc-label-tactical block">{{ __('Body') }}</span>
            <textarea name="body" rows="8" class="gc-admin-input w-full" required>{{ old('body') }}</textarea>
            <p class="text-xs text-gc-muted">{{ __('Plain text only in version one. Keep it readable and short enough for an inbox preview.') }}</p>
        </label>

        <label class="flex items-center gap-2 text-sm">
            <input type="checkbox" name="is_urgent" value="1" @checked(old('is_urgent'))>
            <span>{{ __('Mark as urgent') }}</span>
        </label>

        <div class="flex gap-3">
            <button type="submit" class="gc-admin-btn gc-admin-btn--primary">{{ __('Send now') }}</button>
            <a href="{{ route('admin.messaging.index') }}" class="gc-admin-btn">{{ __('Back') }}</a>
        </div>
    </form>

    <script>
        document.getElementById('audience_type')?.addEventListener('change', function () {
            const wrap = document.getElementById('specific_users_wrap');
            if (!wrap) return;
            wrap.classList.toggle('hidden', this.value !== 'specific_users');
        });
    </script>
</x-admin-layout>
