<?php

namespace App\Http\Controllers\Admin;

use App\Services\AdminImportExport\ImportExportService;
use App\Services\AdminImportExport\ModuleRegistry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminImportExportController extends AdminController
{
    public function show(string $module): View
    {
        $def = ModuleRegistry::get($module);
        abort_if($def === null, 404);
        $this->authorize($def['permission']);

        return view('admin.import-export.show', [
            'module' => $module,
            'definition' => $def,
        ]);
    }

    public function export(string $module, ImportExportService $service): StreamedResponse
    {
        return $service->export($module, request()->user());
    }

    public function template(string $module, ImportExportService $service): StreamedResponse
    {
        return $service->template($module, request()->user());
    }

    public function import(Request $request, string $module, ImportExportService $service): RedirectResponse
    {
        $def = ModuleRegistry::get($module);
        abort_if($def === null, 404);
        $this->authorize($def['permission']);

        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:2048'],
        ]);

        $result = $service->import($module, $request->file('file'), $request->user());

        return redirect()
            ->route('admin.import-export.show', $module)
            ->with('import_result', $result);
    }
}
