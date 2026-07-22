<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BuildingDefinition;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class BuildingDefinitionController extends Controller
{
    public function index(): View
    {
        return view('admin.building-definitions.index', [
            'definitions' => BuildingDefinition::query()->orderBy('sort_order')->orderBy('name')->paginate(25),
        ]);
    }

    public function create(): View
    {
        return view('admin.building-definitions.form', [
            'definition' => new BuildingDefinition([
                'is_active' => true,
                'max_level' => 5,
                'sort_order' => 0,
                'cost_json' => ['levels' => ['1' => ['credits' => 100, 'iron' => 50]]],
                'build_seconds' => ['1' => 60],
                'prerequisites' => [],
                'effects_json' => [],
            ]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $definition = BuildingDefinition::query()->create($this->validated($request));

        return redirect()->route('admin.building-definitions.edit', $definition)->with('status', __('Building definition created.'));
    }

    public function edit(BuildingDefinition $buildingDefinition): View
    {
        return view('admin.building-definitions.form', ['definition' => $buildingDefinition]);
    }

    public function update(Request $request, BuildingDefinition $buildingDefinition): RedirectResponse
    {
        $buildingDefinition->update($this->validated($request, $buildingDefinition));

        return back()->with('status', __('Building definition updated.'));
    }

    public function destroy(BuildingDefinition $buildingDefinition): RedirectResponse
    {
        $buildingDefinition->delete();

        return redirect()->route('admin.building-definitions.index')->with('status', __('Building definition deleted.'));
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?BuildingDefinition $existing = null): array
    {
        $data = $request->validate([
            'key' => ['required', 'string', 'max:64', 'alpha_dash'],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'max_level' => ['required', 'integer', 'min:1', 'max:99'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:9999'],
            'cost_json' => ['required', 'string'],
            'build_seconds' => ['required', 'string'],
            'prerequisites_json' => ['nullable', 'string'],
            'effects_json' => ['nullable', 'string'],
        ]);

        if ($existing === null) {
            $data['key'] = $data['key'] ?: Str::slug($data['name'], '_');
        }

        $data['cost_json'] = $this->decodeJson($data['cost_json'], 'cost_json');
        $data['build_seconds'] = $this->decodeJson($data['build_seconds'], 'build_seconds');
        $data['prerequisites'] = $this->decodeJson($data['prerequisites_json'] ?? '{}', 'prerequisites_json', true);
        $data['effects_json'] = $this->decodeJson($data['effects_json'] ?? '[]', 'effects_json', true);
        unset($data['prerequisites_json']);
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }

    /**
     * @return array<string, mixed>
     */
    private function decodeJson(string $json, string $field, bool $allowEmpty = false): array
    {
        $decoded = json_decode($json, true);
        if (! is_array($decoded)) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                $field => __('Must be valid JSON object.'),
            ]);
        }

        if (! $allowEmpty && $decoded === []) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                $field => __('JSON object cannot be empty.'),
            ]);
        }

        return $decoded;
    }
}
