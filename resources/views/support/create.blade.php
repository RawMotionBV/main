<x-commander-layout>
    <x-slot name="header">
        <x-commander-page-header
            :title="__('New support ticket')"
            :subtitle="__('Choose the type that fits best: suggestion, bug report, or help request.')"
        />
    </x-slot>

    <div class="gc-page-wrap space-y-4">
        <div class="gc-panel gc-panel-body max-w-3xl border-l-2 border-gc-accent text-sm">
            <p>{{ __('Looking for a quick answer?') }}
                <a href="{{ route('help.index') }}" class="text-gc-accent hover:underline ml-1">{{ __('Browse the help center') }}</a>
                {{ __('before submitting a ticket.') }}
            </p>
        </div>

        <form method="POST" action="{{ route('support.store') }}" class="gc-panel gc-panel-body max-w-3xl space-y-5">
            @csrf

            <div class="grid md:grid-cols-2 gap-4">
                <label class="space-y-1">
                    <span class="gc-label-tactical block">{{ __('Ticket type') }}</span>
                    <select name="type" class="gc-admin-input">
                        @foreach ($types as $type)
                            <option value="{{ $type }}" @selected(old('type', $prefillType ?: 'support') === $type)>{{ ucfirst($type) }}</option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('type')" class="mt-1" />
                </label>

                <label class="space-y-1">
                    <span class="gc-label-tactical block">{{ __('Category') }}</span>
                    <select name="category" class="gc-admin-input">
                        @foreach ($categories as $category)
                            <option value="{{ $category }}" @selected(old('category', $prefillCategory ?: 'account_support') === $category)>{{ ucfirst(str_replace('_', ' ', $category)) }}</option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('category')" class="mt-1" />
                </label>
            </div>

            <div class="grid md:grid-cols-2 gap-4">
                <label class="space-y-1">
                    <span class="gc-label-tactical block">{{ __('Priority') }}</span>
                    <select name="priority" class="gc-admin-input">
                        @foreach ($priorities as $priority)
                            <option value="{{ $priority }}" @selected(old('priority', 'normal') === $priority)>{{ ucfirst($priority) }}</option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('priority')" class="mt-1" />
                </label>

                <label class="space-y-1">
                    <span class="gc-label-tactical block">{{ __('Game area') }}</span>
                    <select name="game_area" class="gc-admin-input">
                        <option value="">{{ __('Not sure') }}</option>
                        @foreach ($gameAreas as $area)
                            <option value="{{ $area }}" @selected(old('game_area') === $area)>{{ ucfirst(str_replace('_', ' ', $area)) }}</option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('game_area')" class="mt-1" />
                </label>
            </div>

            @if ($activeRound)
                <p class="text-xs text-gc-muted">{{ __('Current round context will be attached automatically: :name', ['name' => $activeRound->name]) }}</p>
            @endif

            <label class="space-y-1 block">
                <span class="gc-label-tactical block">{{ __('Subject') }}</span>
                <input type="text" name="subject" value="{{ old('subject') }}" class="gc-admin-input w-full" maxlength="255" required>
                <x-input-error :messages="$errors->get('subject')" class="mt-1" />
            </label>

            <label class="space-y-1 block">
                <span class="gc-label-tactical block">{{ __('Message') }}</span>
                <textarea name="message" rows="8" class="gc-admin-input w-full" required>{{ old('message') }}</textarea>
                <p class="text-xs text-gc-muted">{{ __('Describe what happened, where it happened, and what you expected instead.') }}</p>
                <x-input-error :messages="$errors->get('message')" class="mt-1" />
            </label>

            <div class="flex flex-wrap gap-3">
                <button type="submit" class="gc-admin-btn gc-admin-btn--primary">{{ __('Submit ticket') }}</button>
                <a href="{{ route('support.index') }}" class="gc-admin-btn">{{ __('Back to tickets') }}</a>
                <a href="{{ route('suggestions.create') }}" class="gc-admin-btn">{{ __('Submit a feature idea instead') }}</a>
            </div>
        </form>
    </div>
</x-commander-layout>
