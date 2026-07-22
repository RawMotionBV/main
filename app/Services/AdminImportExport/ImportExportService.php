<?php

namespace App\Services\AdminImportExport;

use App\Models\User;
use App\Services\Admin\AdminAudit;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ImportExportService
{
    public function export(string $moduleKey, User $user): StreamedResponse
    {
        $def = $this->definition($moduleKey);
        $this->authorize($user, $def);

        /** @var class-string<\Illuminate\Database\Eloquent\Model> $modelClass */
        $modelClass = $def['model'];
        $query = $modelClass::query();
        if ($moduleKey === 'factions') {
            $query->with('homeSector');
        }
        if ($moduleKey === 'sectors') {
            $query->with('controllingFaction');
        }
        if ($moduleKey === 'mines') {
            $query->ordered();
        }

        $rows = [];
        foreach ($query->cursor() as $model) {
            $rows[] = ($def['export'])($model);
        }

        $filename = sprintf('%s-%s.csv', $def['filename'], now()->format('Y-m-d_His'));

        AdminAudit::log(
            $user,
            'data.export',
            __(':name exported :module CSV (:count rows)', [
                'name' => $user->name,
                'module' => $def['label'],
                'count' => count($rows),
            ]),
            $moduleKey,
            ['rows' => count($rows)],
        );

        return Csv::download($filename, $def['columns'], $rows);
    }

    public function template(string $moduleKey, User $user): StreamedResponse
    {
        $def = $this->definition($moduleKey);
        $this->authorize($user, $def);

        $filename = sprintf('%s-template.csv', $def['filename']);

        return Csv::download($filename, $def['columns'], []);
    }

    /**
     * @return array{
     *   created: int,
     *   updated: int,
     *   failed: int,
     *   errors: list<string>
     * }
     */
    public function import(string $moduleKey, UploadedFile $file, User $user): array
    {
        $def = $this->definition($moduleKey);
        $this->authorize($user, $def);

        $parsed = Csv::parse($file->getRealPath() ?: $file->path());
        $missing = array_diff($def['required'], $parsed['headers']);
        if ($missing !== []) {
            return [
                'created' => 0,
                'updated' => 0,
                'failed' => 0,
                'errors' => [__('Missing required columns: :cols', ['cols' => implode(', ', $missing)])],
            ];
        }

        $created = 0;
        $updated = 0;
        $failed = 0;
        $errors = [];

        foreach ($parsed['rows'] as $row) {
            $line = $row['_csv_line'] ?? '?';
            unset($row['_csv_line']);

            $rowErrors = ModuleRegistry::validateRow($def, $row);
            if ($rowErrors !== []) {
                $failed++;
                $errors[] = __('Row :line: :msg', ['line' => $line, 'msg' => implode('; ', $rowErrors)]);

                continue;
            }

            try {
                $attributes = ($def['import'])($row);
                $existing = ModuleRegistry::findExisting($def, $row);

                DB::transaction(function () use ($def, $attributes, $existing, &$created, &$updated): void {
                    if ($existing) {
                        $existing->update($attributes);
                        $updated++;
                    } else {
                        $modelClass = $def['model'];
                        $modelClass::query()->create($attributes);
                        $created++;
                    }
                });
            } catch (\Throwable $e) {
                $failed++;
                $errors[] = __('Row :line: :msg', ['line' => $line, 'msg' => $e->getMessage()]);
            }
        }

        if (isset($def['after_import'])) {
            ($def['after_import'])();
        }

        AdminAudit::log(
            $user,
            'data.import',
            __(':name imported :module — :created created, :updated updated, :failed failed', [
                'name' => $user->name,
                'module' => $def['label'],
                'created' => $created,
                'updated' => $updated,
                'failed' => $failed,
            ]),
            $moduleKey,
            compact('created', 'updated', 'failed'),
        );

        return compact('created', 'updated', 'failed', 'errors');
    }

    /**
     * @return array<string, mixed>
     */
    private function definition(string $moduleKey): array
    {
        $def = ModuleRegistry::get($moduleKey);
        if ($def === null) {
            abort(404);
        }

        return $def;
    }

    /**
     * @param  array<string, mixed>  $def
     */
    private function authorize(User $user, array $def): void
    {
        abort_unless($user->can($def['permission']), 403);
    }
}
