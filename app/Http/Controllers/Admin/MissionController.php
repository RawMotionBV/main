<?php

namespace App\Http\Controllers\Admin;

use App\Enums\MissionRiskLevel;
use App\Http\Controllers\Controller;
use App\Models\Mission;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MissionController extends Controller
{
    public function index(): View
    {
        return view('admin.missions.index', [
            'missions' => Mission::query()->orderByDesc('is_active')->orderBy('title')->paginate(20),
        ]);
    }

    public function create(): View
    {
        return view('admin.missions.create', [
            'mission' => new Mission(['is_active' => true, 'duration_minutes' => 30]),
            'riskLevels' => MissionRiskLevel::cases(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $mission = Mission::query()->create($this->validated($request));

        return redirect()->route('admin.missions.edit', $mission)->with('status', __('Mission created.'));
    }

    public function edit(Mission $mission): View
    {
        return view('admin.missions.edit', [
            'mission' => $mission,
            'riskLevels' => MissionRiskLevel::cases(),
        ]);
    }

    public function update(Request $request, Mission $mission): RedirectResponse
    {
        $mission->update($this->validated($request));

        return back()->with('status', __('Mission updated.'));
    }

    public function destroy(Mission $mission): RedirectResponse
    {
        if ($mission->missionRuns()->exists()) {
            return back()->withErrors([
                'mission' => __('Cannot delete: players have mission history. Disable the mission instead.'),
            ]);
        }

        $mission->delete();

        return redirect()->route('admin.missions.index')->with('status', __('Mission deleted.'));
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'duration_minutes' => ['required', 'integer', 'min:1', 'max:10080'],
            'reward_credits' => ['required', 'integer', 'min:0'],
            'reward_iron' => ['required', 'integer', 'min:0'],
            'reward_crystal' => ['required', 'integer', 'min:0'],
            'reward_gas' => ['required', 'integer', 'min:0'],
            'risk_level' => ['required', Rule::enum(MissionRiskLevel::class)],
        ]);
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}
