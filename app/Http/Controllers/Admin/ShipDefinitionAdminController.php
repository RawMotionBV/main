<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ShipDefinition;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ShipDefinitionAdminController extends Controller
{
    public function index(): View
    {
        return view('admin.ship-definitions.index', [
            'definitions' => ShipDefinition::query()->orderBy('name')->paginate(20),
        ]);
    }

    public function create(): View
    {
        return view('admin.ship-definitions.form', [
            'definition' => new ShipDefinition(['is_active' => true, 'build_seconds' => 1800]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $definition = ShipDefinition::query()->create($this->validated($request));

        return redirect()->route('admin.ship-definitions.edit', $definition)->with('status', __('Ship definition created.'));
    }

    public function edit(ShipDefinition $shipDefinition): View
    {
        return view('admin.ship-definitions.form', ['definition' => $shipDefinition]);
    }

    public function update(Request $request, ShipDefinition $shipDefinition): RedirectResponse
    {
        $shipDefinition->update($this->validated($request));

        return back()->with('status', __('Ship definition updated.'));
    }

    public function destroy(ShipDefinition $shipDefinition): RedirectResponse
    {
        $shipDefinition->delete();

        return redirect()->route('admin.ship-definitions.index')->with('status', __('Ship definition deleted.'));
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'key' => ['required', 'string', 'max:120'],
            'name' => ['required', 'string', 'max:255'],
            'ship_class' => ['required', 'string', 'max:255'],
            'build_seconds' => ['required', 'integer', 'min:0', 'max:5256000'],
            'max_health' => ['nullable', 'integer', 'min:1', 'max:9999'],
            'attack' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'defense' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'speed' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'repair_cost_credits' => ['nullable', 'integer', 'min:0'],
            'cost_iron' => ['nullable', 'integer', 'min:0'],
            'cost_iridium' => ['nullable', 'integer', 'min:0'],
            'cost_uranium' => ['nullable', 'integer', 'min:0'],
            'cost_sulfur' => ['nullable', 'integer', 'min:0'],
            'cost_gas' => ['nullable', 'integer', 'min:0'],
            'cost_electricity' => ['nullable', 'integer', 'min:0'],
        ]);

        $costJson = [];
        foreach (\App\Support\ResourceMap::keys() as $key) {
            $costJson[$key] = (int) ($data['cost_'.$key] ?? 0);
            unset($data['cost_'.$key]);
        }
        $data['cost_json'] = $costJson;
        $data['max_health'] = (int) ($data['max_health'] ?? 100);
        $data['attack'] = (int) ($data['attack'] ?? 10);
        $data['defense'] = (int) ($data['defense'] ?? 10);
        $data['speed'] = (int) ($data['speed'] ?? 10);
        $data['repair_cost_credits'] = (int) ($data['repair_cost_credits'] ?? 100);
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}
