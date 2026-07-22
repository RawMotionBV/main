<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Faction;
use App\Models\Sector;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class FactionController extends Controller
{
    public function index(): View
    {
        return view('admin.factions.index', [
            'factions' => Faction::query()->with('homeSector')->orderBy('name')->paginate(20),
        ]);
    }

    public function create(): View
    {
        return view('admin.factions.form', [
            'faction' => new Faction(['is_active' => true]),
            'sectors' => Sector::query()->orderBy('name')->pluck('name', 'id'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $faction = Faction::query()->create($this->validated($request));

        return redirect()->route('admin.factions.edit', $faction)->with('status', __('Faction created.'));
    }

    public function edit(Faction $faction): View
    {
        return view('admin.factions.form', [
            'faction' => $faction,
            'sectors' => Sector::query()->orderBy('name')->pluck('name', 'id'),
        ]);
    }

    public function update(Request $request, Faction $faction): RedirectResponse
    {
        $faction->update($this->validated($request, $faction));

        return back()->with('status', __('Faction updated.'));
    }

    public function destroy(Faction $faction): RedirectResponse
    {
        if ($faction->playerReputations()->exists()) {
            return back()->withErrors(['faction' => __('Cannot delete: player reputation records exist. Disable instead.')]);
        }

        $faction->delete();

        return redirect()->route('admin.factions.index')->with('status', __('Faction deleted.'));
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?Faction $existing = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:255', 'alpha_dash'],
            'description' => ['required', 'string'],
            'doctrine' => ['required', 'string', 'max:255'],
            'home_sector_id' => ['nullable', 'exists:sectors,id'],
        ]);
        $data['is_playable'] = $request->boolean('is_playable');
        $data['is_active'] = $request->boolean('is_active');
        if ($existing === null && empty($data['slug'])) {
            $data['slug'] = Str::slug($data['name']);
        }

        return $data;
    }
}
