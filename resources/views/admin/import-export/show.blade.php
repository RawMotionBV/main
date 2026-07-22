<x-admin-layout>
    <x-slot name="header">
        @include('admin.partials.page-header', ['title' => __('Import / export: :module', ['module' => $definition['label']])])
    </x-slot>

    <div class="space-y-6 max-w-3xl">
        <section class="gc-panel gc-panel-body space-y-3">
            <h2 class="gc-section-title">{{ __('Export') }}</h2>
            <p class="text-sm text-gc-secondary">{{ __('Download all current records as CSV for backup or editing.') }}</p>
            <a href="{{ route('admin.import-export.export', $module) }}" class="gc-admin-btn gc-admin-btn--primary">{{ __('Download CSV') }}</a>
        </section>

        <section class="gc-panel gc-panel-body space-y-3">
            <h2 class="gc-section-title">{{ __('Template') }}</h2>
            <p class="text-sm text-gc-secondary">{{ __('Empty CSV with the correct column headers.') }}</p>
            <a href="{{ route('admin.import-export.template', $module) }}" class="gc-admin-btn">{{ __('Download template') }}</a>
        </section>

        <section class="gc-panel gc-panel-body space-y-4">
            <h2 class="gc-section-title">{{ __('Import') }}</h2>
            <p class="text-sm text-gc-secondary">
                {{ __('Upload CSV (UTF-8). Rows update existing records when :match match; otherwise new records are created. No records are deleted.', [
                    'match' => implode(' '.__('or').' ', $definition['match']),
                ]) }}
            </p>

            <div class="text-xs text-gc-muted font-mono bg-gc-s0 border border-gc-border rounded p-3">
                <p class="text-gc-label-tactical mb-2">{{ __('Columns') }}</p>
                <p>{{ implode(', ', $definition['columns']) }}</p>
                <p class="mt-2 text-gc-warning">{{ __('Required: :cols', ['cols' => implode(', ', $definition['required'])]) }}</p>
            </div>

            @if (session('import_result'))
                @php($r = session('import_result'))
                <div class="rounded border border-gc-border bg-gc-s0 p-3 text-sm">
                    <p class="text-gc-text">
                        {{ __('Created: :c · Updated: :u · Failed: :f', ['c' => $r['created'], 'u' => $r['updated'], 'f' => $r['failed']]) }}
                    </p>
                    @if (! empty($r['errors']))
                        <ul class="mt-2 list-disc list-inside text-gc-warning text-xs max-h-48 overflow-y-auto">
                            @foreach ($r['errors'] as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            @endif

            <form method="POST" action="{{ route('admin.import-export.import', $module) }}" enctype="multipart/form-data" class="space-y-3">
                @csrf
                <input type="file" name="file" accept=".csv,text/csv,text/plain" required class="block text-sm text-gc-secondary">
                @error('file')
                    <p class="text-sm text-red-400">{{ $message }}</p>
                @enderror
                <button type="submit" class="gc-admin-btn gc-admin-btn--primary">{{ __('Import CSV') }}</button>
            </form>
        </section>

        <a href="{{ url()->previous() }}" class="text-sm text-gc-accent hover:underline">{{ __('Back') }}</a>
    </div>
</x-admin-layout>
