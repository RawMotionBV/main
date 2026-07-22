<x-admin-layout>
    @include('admin.partials.page-header', ['title' => $tree->name])

    @if (session('status'))
        <p class="gc-flash gc-flash--success mb-4">{{ session('status') }}</p>
    @endif

    <form method="POST" action="{{ route('admin.season-unlocks.nodes.store', $tree) }}" class="gc-panel gc-panel-body mb-6 space-y-3 max-w-2xl">
        @csrf
        <h2 class="gc-section-title">{{ __('Add node') }}</h2>
        <input type="text" name="name" class="gc-admin-input w-full" required placeholder="{{ __('Node name') }}">
        <select name="parent_id" class="gc-admin-input w-full">
            <option value="">{{ __('No parent (root)') }}</option>
            @foreach ($nodes as $node)
                <option value="{{ $node->id }}">{{ $node->name }}</option>
            @endforeach
        </select>
        <select name="linked_entity_type" class="gc-admin-input w-full">
            <option value="">{{ __('No linked content') }}</option>
            @foreach ($entityTypes as $type)
                <option value="{{ $type->value }}">{{ $type->label() }}</option>
            @endforeach
        </select>
        <input type="number" name="linked_entity_id" class="gc-admin-input w-full" placeholder="{{ __('Linked entity ID') }}">
        <textarea name="description" rows="2" class="gc-admin-input w-full"></textarea>
        <button type="submit" class="gc-admin-btn gc-admin-btn--primary">{{ __('Add node') }}</button>
    </form>

    <ul class="space-y-2">
        @foreach ($nodes as $node)
            <li class="gc-panel gc-panel-body flex justify-between gap-4 text-sm">
                <div>
                    <p class="font-tactical text-gc-text">{{ $node->name }}</p>
                    <p class="text-xs text-gc-muted">
                        @if ($node->parent_id) {{ __('Child of #:id', ['id' => $node->parent_id]) }} · @endif
                        @if ($node->linked_entity_type)
                            {{ $node->linked_entity_type->label() }} #{{ $node->linked_entity_id }}
                        @else
                            {{ __('No link') }}
                        @endif
                    </p>
                </div>
                <form method="POST" action="{{ route('admin.season-unlocks.nodes.destroy', $node) }}" onsubmit="return confirm('Delete node?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="gc-admin-btn text-xs">{{ __('Delete') }}</button>
                </form>
            </li>
        @endforeach
    </ul>

    <p class="mt-6"><a href="{{ route('admin.season-unlocks.index') }}" class="text-gc-accent">&larr; {{ __('All trees') }}</a></p>
</x-admin-layout>
