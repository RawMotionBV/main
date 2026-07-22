<?php

namespace App\Http\Controllers\Admin;

use App\Enums\SectorDangerLevel;
use App\Enums\SectorResourceFocus;
use App\Http\Controllers\Controller;
use App\Models\Faction;
use App\Models\Sector;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SectorController extends Controller
{
    public function index(): View
    {
        return view('admin.sectors.index', [
            'sectors' => Sector::query()->with('controllingFaction')->orderBy('name')->paginate(20),
        ]);
    }

    public function create(): View
    {
        return view('admin.sectors.form', [
            'sector' => new Sector(['is_active' => true, 'min_commander_level' => 1]),
            'factions' => Faction::query()->orderBy('name')->pluck('name', 'id'),
            'dangerLevels' => SectorDangerLevel::cases(),
            'focuses' => SectorResourceFocus::cases(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $sector = Sector::query()->create($this->validated($request));

        return redirect()->route('admin.sectors.edit', $sector)->with('status', __('Sector created.'));
    }

    public function edit(Sector $sector): View
    {
        return view('admin.sectors.form', [
            'sector' => $sector,
            'factions' => Faction::query()->orderBy('name')->pluck('name', 'id'),
            'dangerLevels' => SectorDangerLevel::cases(),
            'focuses' => SectorResourceFocus::cases(),
        ]);
    }

    public function update(Request $request, Sector $sector): RedirectResponse
    {
        $sector->update($this->validated($request, $sector));

        return back()->with('status', __('Sector updated.'));
    }

    public function destroy(Sector $sector): RedirectResponse
    {
        if ($sector->playerProfiles()->exists()) {
            return back()->withErrors(['sector' => __('Cannot delete: commanders are anchored here. Disable instead.')]);
        }

        $sector->delete();

        return redirect()->route('admin.sectors.index')->with('status', __('Sector deleted.'));
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?Sector $existing = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:255', 'alpha_dash'],
            'description' => ['required', 'string'],
            'danger_level' => ['required', Rule::enum(SectorDangerLevel::class)],
            'resource_focus' => ['required', Rule::enum(SectorResourceFocus::class)],
            'min_commander_level' => ['required', 'integer', 'min:1', 'max:99'],
            'controlling_faction_id' => ['nullable', 'exists:factions,id'],
        ]);
        $data['is_starting_sector'] = $request->boolean('is_starting_sector');
        $data['is_active'] = $request->boolean('is_active');
        if ($existing === null && empty($data['slug'])) {
            $data['slug'] = Str::slug($data['name']);
        }

        return $data;
    }
}
