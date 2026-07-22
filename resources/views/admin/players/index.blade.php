<x-admin-layout>
    <x-slot name="header">
        <header class="border-b border-gc-border/80">
            <div class="max-w-2xl mx-auto px-4 py-4">
                <h1 class="text-xl font-semibold text-gc-text">{{ __('Players') }}</h1>
            </div>
        </header>
    </x-slot>

    <div class="pt-5">
        <ul class="space-y-2">
            @foreach ($users as $user)
                <li class="gc-panel px-3 py-3 flex items-center justify-between gap-3">
                    <div class="min-w-0">
                        <a href="{{ route('admin.players.show', $user) }}" class="font-medium text-gc-cyan hover:underline truncate block">
                            {{ $user->name }}
                            @if ($user->roles->isNotEmpty())
                                <span class="font-mono text-[10px] text-amber-400">{{ $user->roles->pluck('name')->join(', ') }}</span>
                            @elseif ($user->is_admin)
                                <span class="font-mono text-[10px] text-amber-400">admin</span>
                            @endif
                        </a>
                        <p class="font-mono text-[11px] text-gc-muted truncate">{{ $user->email }}</p>
                    </div>
                    <p class="font-mono text-[10px] text-gc-muted shrink-0">
                        {{ $user->ships_count }} ships · {{ $user->mission_runs_count }} runs
                    </p>
                </li>
            @endforeach
        </ul>

        <div class="mt-4">{{ $users->links() }}</div>
    </div>
</x-admin-layout>
