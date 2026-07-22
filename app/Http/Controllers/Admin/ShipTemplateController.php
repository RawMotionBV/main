<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ShipTemplate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ShipTemplateController extends Controller
{
    public function index(): View
    {
        return view('admin.ship-templates.index', [
            'templates' => ShipTemplate::query()->orderBy('name')->paginate(20),
        ]);
    }

    public function create(): View
    {
        return view('admin.ship-templates.form', [
            'template' => new ShipTemplate(['is_active' => true, 'max_health' => 100]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $template = ShipTemplate::query()->create($this->validated($request));

        return redirect()->route('admin.ship-templates.edit', $template)->with('status', __('Ship template created.'));
    }

    public function edit(ShipTemplate $shipTemplate): View
    {
        return view('admin.ship-templates.form', ['template' => $shipTemplate]);
    }

    public function update(Request $request, ShipTemplate $shipTemplate): RedirectResponse
    {
        $shipTemplate->update($this->validated($request));

        return back()->with('status', __('Ship template updated.'));
    }

    public function destroy(ShipTemplate $shipTemplate): RedirectResponse
    {
        $shipTemplate->delete();

        return redirect()->route('admin.ship-templates.index')->with('status', __('Ship template deleted.'));
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'ship_class' => ['required', 'string', 'max:255'],
            'max_health' => ['required', 'integer', 'min:1', 'max:9999'],
            'attack' => ['required', 'integer', 'min:0', 'max:9999'],
            'defense' => ['required', 'integer', 'min:0', 'max:9999'],
            'speed' => ['required', 'integer', 'min:0', 'max:9999'],
            'repair_cost_credits' => ['required', 'integer', 'min:0'],
            'build_duration_minutes' => ['required', 'integer', 'min:0', 'max:525600'],
            'research_duration_minutes' => ['required', 'integer', 'min:0', 'max:525600'],
        ]);
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}
