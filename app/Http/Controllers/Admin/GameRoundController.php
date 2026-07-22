<?php

namespace App\Http\Controllers\Admin;

use App\Enums\GameRoundStatus;
use App\Http\Controllers\Controller;
use App\Models\GameRound;
use App\Support\GalacticSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class GameRoundController extends Controller
{
    public function index(): View
    {
        return view('admin.game-rounds.index', [
            'rounds' => GameRound::query()->orderByDesc('start_at')->paginate(15),
            'active' => GameRound::active(),
        ]);
    }

    public function create(): View
    {
        $weeks = (int) GalacticSettings::get('rounds.default_duration_weeks', 4);

        return view('admin.game-rounds.form', [
            'round' => new GameRound([
                'duration_weeks' => $weeks,
                'status' => 'scheduled',
                'start_at' => now()->startOfDay(),
            ]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $round = new GameRound($this->validated($request));
        $round->sequence = (int) GameRound::query()->max('sequence') + 1;
        $round->syncEndFromDuration();
        $round->syncActiveSeasonStart();
        if ($round->is_active) {
            GameRound::query()->where('id', '!=', 0)->update(['is_active' => false]);
        }
        $round->save();

        return redirect()->route('admin.game-rounds.index')->with('status', __('Round created.'));
    }

    public function edit(GameRound $gameRound): View
    {
        return view('admin.game-rounds.form', ['round' => $gameRound]);
    }

    public function update(Request $request, GameRound $gameRound): RedirectResponse
    {
        $gameRound->fill($this->validated($request));
        $gameRound->syncEndFromDuration();
        $gameRound->syncActiveSeasonStart();
        if ($gameRound->is_active) {
            GameRound::query()->whereKeyNot($gameRound->id)->update(['is_active' => false]);
        }
        $gameRound->save();

        return back()->with('status', __('Round updated.'));
    }

    public function destroy(GameRound $gameRound): RedirectResponse
    {
        if ($gameRound->is_active) {
            return back()->withErrors(['round' => __('Cannot delete the active round. Deactivate first.')]);
        }
        $gameRound->delete();

        return redirect()->route('admin.game-rounds.index')->with('status', __('Round deleted.'));
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'start_at' => ['required', 'date'],
            'duration_weeks' => ['required', 'integer', 'min:1', 'max:52'],
            'status' => ['required', Rule::in(GameRoundStatus::values())],
            'notes' => ['nullable', 'string'],
        ]);
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}
