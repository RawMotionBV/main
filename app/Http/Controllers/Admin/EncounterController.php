<?php

namespace App\Http\Controllers\Admin;

use App\Enums\SectorDangerLevel;
use App\Http\Controllers\Controller;
use App\Models\Encounter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class EncounterController extends Controller
{
    public function index(): View
    {
        return view('admin.encounters.index', [
            'encounters' => Encounter::query()->orderBy('title')->paginate(20),
        ]);
    }

    public function create(): View
    {
        return view('admin.encounters.form', [
            'encounter' => new Encounter(['is_active' => true]),
            'dangerLevels' => SectorDangerLevel::cases(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $encounter = Encounter::query()->create($this->validated($request));

        return redirect()->route('admin.encounters.edit', $encounter)->with('status', __('Encounter created.'));
    }

    public function edit(Encounter $encounter): View
    {
        return view('admin.encounters.form', [
            'encounter' => $encounter,
            'dangerLevels' => SectorDangerLevel::cases(),
        ]);
    }

    public function update(Request $request, Encounter $encounter): RedirectResponse
    {
        $encounter->update($this->validated($request, $encounter));

        return back()->with('status', __('Encounter updated.'));
    }

    public function destroy(Encounter $encounter): RedirectResponse
    {
        if ($encounter->encounterRuns()->exists()) {
            return back()->withErrors(['encounter' => __('Cannot delete: combat history exists.')]);
        }
        $encounter->delete();

        return redirect()->route('admin.encounters.index')->with('status', __('Encounter deleted.'));
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?Encounter $existing = null): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:255', 'alpha_dash'],
            'description' => ['required', 'string'],
            'encounter_type' => ['required', 'string', 'max:64'],
            'danger_level' => ['required', Rule::enum(SectorDangerLevel::class)],
            'enemy_power_base' => ['required', 'integer', 'min:1'],
            'reward_credits' => ['required', 'integer', 'min:0'],
            'reward_iron' => ['required', 'integer', 'min:0'],
            'reward_crystal' => ['required', 'integer', 'min:0'],
            'reward_gas' => ['required', 'integer', 'min:0'],
            'penalty_credits' => ['required', 'integer', 'min:0'],
        ]);
        $data['is_active'] = $request->boolean('is_active');
        if ($existing === null && empty($data['slug'])) {
            $data['slug'] = Str::slug($data['title']);
        }

        return $data;
    }
}
