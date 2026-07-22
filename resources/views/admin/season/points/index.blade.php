<x-admin-layout>
    @include('admin.partials.page-header', ['title' => __('Season point values')])

    @if (session('status'))
        <p class="gc-flash gc-flash--success mb-4">{{ session('status') }}</p>
    @endif

    <form method="POST" action="{{ route('admin.season-points.store') }}" class="gc-panel gc-panel-body mb-6 space-y-3 max-w-3xl">
        @csrf
        <h2 class="gc-section-title">{{ __('Add point value') }}</h2>
        <div class="grid gap-3 sm:grid-cols-2">
            <label class="block text-sm">
                <span class="gc-label-tactical">{{ __('Entity type') }}</span>
                <select name="entity_type" class="gc-admin-input w-full mt-1" required>
                    @foreach ($entityTypes as $type)
                        <option value="{{ $type->value }}">{{ $type->label() }}</option>
                    @endforeach
                </select>
            </label>
            <label class="block text-sm">
                <span class="gc-label-tactical">{{ __('Entity ID') }}</span>
                <input type="number" name="entity_id" class="gc-admin-input w-full mt-1" min="1">
            </label>
            <label class="block text-sm">
                <span class="gc-label-tactical">{{ __('Entity key') }}</span>
                <input type="text" name="entity_key" class="gc-admin-input w-full mt-1" maxlength="128">
            </label>
            <label class="block text-sm">
                <span class="gc-label-tactical">{{ __('Label') }}</span>
                <input type="text" name="label" class="gc-admin-input w-full mt-1">
            </label>
            <label class="block text-sm">
                <span class="gc-label-tactical">{{ __('Points') }}</span>
                <input type="number" name="points" class="gc-admin-input w-full mt-1" required>
            </label>
            <label class="block text-sm">
                <span class="gc-label-tactical">{{ __('Points per extra level') }}</span>
                <input type="number" name="points_per_level" class="gc-admin-input w-full mt-1">
            </label>
        </div>
        <button type="submit" class="gc-admin-btn gc-admin-btn--primary">{{ __('Save') }}</button>
    </form>

    <div class="gc-panel gc-panel-body overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="text-left text-gc-muted border-b border-gc-border">
                    <th class="py-2">{{ __('Type') }}</th>
                    <th class="py-2">{{ __('Target') }}</th>
                    <th class="py-2">{{ __('Points') }}</th>
                    <th class="py-2"></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($rows as $row)
                    <tr class="border-b border-gc-border/60">
                        <td class="py-2">{{ $row->entity_type->label() }}</td>
                        <td class="py-2">{{ $row->label ?? $row->entity_key ?? $row->entity_id }}</td>
                        <td class="py-2">{{ $row->points }} @if($row->points_per_level)+ {{ $row->points_per_level }}/lvl @endif</td>
                        <td class="py-2 text-right">
                            <form method="POST" action="{{ route('admin.season-points.destroy', $row) }}" onsubmit="return confirm('Delete?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="gc-admin-btn text-xs">{{ __('Delete') }}</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <div class="mt-4">{{ $rows->links() }}</div>
    </div>
</x-admin-layout>
