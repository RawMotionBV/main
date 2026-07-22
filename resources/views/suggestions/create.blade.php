<x-commander-layout>
    <x-slot name="header">
        <x-commander-page-header
            :title="__('Submit a feature idea')"
            :subtitle="__('Describe one clear improvement. Duplicate ideas may be merged; declined items include an explanation when possible.')"
        />
    </x-slot>

    <div class="gc-page-wrap">
        <form method="POST" action="{{ route('suggestions.store') }}" class="gc-panel gc-panel-body max-w-3xl space-y-5">
            @csrf

            <label class="space-y-1 block">
                <span class="gc-label-tactical block">{{ __('Title') }}</span>
                <input type="text" name="title" value="{{ old('title') }}" class="gc-admin-input w-full" maxlength="255" required>
                <x-input-error :messages="$errors->get('title')" class="mt-1" />
            </label>

            <label class="space-y-1 block">
                <span class="gc-label-tactical block">{{ __('Short summary') }} <span class="text-gc-muted font-normal">({{ __('optional') }})</span></span>
                <input type="text" name="summary" value="{{ old('summary') }}" class="gc-admin-input w-full" maxlength="500">
                <x-input-error :messages="$errors->get('summary')" class="mt-1" />
            </label>

            <label class="space-y-1 block">
                <span class="gc-label-tactical block">{{ __('Category') }}</span>
                <select name="category" class="gc-admin-input w-full">
                    @foreach ($categories as $category)
                        <option value="{{ $category }}" @selected(old('category', 'quality_of_life') === $category)>{{ ucfirst(str_replace('_', ' ', $category)) }}</option>
                    @endforeach
                </select>
                <x-input-error :messages="$errors->get('category')" class="mt-1" />
            </label>

            <label class="space-y-1 block">
                <span class="gc-label-tactical block">{{ __('Description') }}</span>
                <textarea name="description" rows="10" class="gc-admin-input w-full" required>{{ old('description') }}</textarea>
                <p class="text-xs text-gc-muted">{{ __('Explain the problem, your proposed solution, and who benefits.') }}</p>
                <x-input-error :messages="$errors->get('description')" class="mt-1" />
            </label>

            <label class="flex gap-3 items-start text-sm">
                <input type="checkbox" name="disclaimer_ack" value="1" class="mt-1" @checked(old('disclaimer_ack')) required>
                <span>{{ __('I understand votes inform prioritization but do not guarantee implementation. Staff may merge duplicates, decline out-of-scope ideas, or adjust visibility.') }}</span>
            </label>
            <x-input-error :messages="$errors->get('disclaimer_ack')" class="mt-1" />

            <div class="flex flex-wrap gap-3">
                <button type="submit" class="gc-admin-btn gc-admin-btn--primary">{{ __('Submit suggestion') }}</button>
                <a href="{{ route('suggestions.index') }}" class="gc-admin-btn">{{ __('Back to list') }}</a>
            </div>
        </form>
    </div>
</x-commander-layout>
