<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MiningAction;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class MiningActionController extends Controller
{
    public function index(): View
    {
        return view('admin.mining-actions.index', [
            'actions' => MiningAction::query()->ordered()->paginate(20),
        ]);
    }

    public function create(): View
    {
        return view('admin.mining-actions.form', [
            'miningAction' => new MiningAction([
                'is_active' => true,
                'cooldown_minutes' => 5,
                'rewards' => [],
                'costs' => [],
            ]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $action = MiningAction::query()->create($this->validated($request));

        return redirect()->route('admin.mining-actions.edit', $action)->with('status', __('Mining operation created.'));
    }

    public function edit(MiningAction $miningAction): View
    {
        return view('admin.mining-actions.form', ['miningAction' => $miningAction]);
    }

    public function update(Request $request, MiningAction $miningAction): RedirectResponse
    {
        $miningAction->update($this->validated($request, $miningAction));

        return back()->with('status', __('Mining operation updated.'));
    }

    public function destroy(MiningAction $miningAction): RedirectResponse
    {
        $miningAction->delete();

        return redirect()->route('admin.mining-actions.index')->with('status', __('Mining operation deleted.'));
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?MiningAction $existing = null): array
    {
        $data = $request->validate([
            'key' => ['required', 'string', 'max:64', 'alpha_dash'],
            'title' => ['required', 'string', 'max:255'],
            'detail' => ['required', 'string'],
            'resource_output_type' => ['nullable', 'string', 'max:32'],
            'production_amount' => ['required', 'integer', 'min:0'],
            'cooldown_minutes' => ['required', 'integer', 'min:0', 'max:10080'],
            'build_duration_minutes' => ['required', 'integer', 'min:0', 'max:525600'],
            'research_duration_minutes' => ['required', 'integer', 'min:0', 'max:525600'],
            'upgrade_duration_minutes' => ['required', 'integer', 'min:0', 'max:525600'],
            'unlock_commander_level' => ['required', 'integer', 'min:1', 'max:99'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:999'],
            'rewards_json' => ['nullable', 'string'],
            'costs_json' => ['nullable', 'string'],
        ]);

        if ($existing === null) {
            $data['key'] = $data['key'] ?: Str::slug($data['title'], '_');
        }

        $data['rewards'] = $this->decodeJsonObject($data['rewards_json'] ?? '{}', 'rewards_json');
        $data['costs'] = $this->decodeJsonObject($data['costs_json'] ?? '{}', 'costs_json');
        unset($data['rewards_json'], $data['costs_json']);
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }

    /**
     * @return array<string, int>
     */
    private function decodeJsonObject(string $json, string $field): array
    {
        $decoded = json_decode($json, true);
        if (! is_array($decoded)) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                $field => __('Must be valid JSON object, e.g. {"iron": 35, "credits": 15}'),
            ]);
        }

        return $decoded;
    }
}
