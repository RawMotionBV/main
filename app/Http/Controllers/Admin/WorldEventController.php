<?php

namespace App\Http\Controllers\Admin;

use App\Enums\WorldEventScope;
use App\Enums\WorldEventType;
use App\Http\Controllers\Controller;
use App\Models\WorldEvent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class WorldEventController extends Controller
{
    public function index(): View
    {
        return view('admin.world-events.index', [
            'events' => WorldEvent::query()->orderBy('title')->paginate(20),
        ]);
    }

    public function create(): View
    {
        return view('admin.world-events.form', [
            'worldEvent' => new WorldEvent(['is_active' => true, 'weight' => 10, 'duration_hours' => 24]),
            'types' => WorldEventType::cases(),
            'scopes' => WorldEventScope::cases(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $event = WorldEvent::query()->create($this->validated($request));

        return redirect()->route('admin.world-events.edit', $event)->with('status', __('World event created.'));
    }

    public function edit(WorldEvent $worldEvent): View
    {
        return view('admin.world-events.form', [
            'worldEvent' => $worldEvent,
            'types' => WorldEventType::cases(),
            'scopes' => WorldEventScope::cases(),
        ]);
    }

    public function update(Request $request, WorldEvent $worldEvent): RedirectResponse
    {
        $worldEvent->update($this->validated($request, $worldEvent));

        return back()->with('status', __('World event updated.'));
    }

    public function destroy(WorldEvent $worldEvent): RedirectResponse
    {
        if ($worldEvent->playerInstances()->exists()) {
            return back()->withErrors(['world_event' => __('Cannot delete: assigned to players. Disable instead.')]);
        }
        $worldEvent->delete();

        return redirect()->route('admin.world-events.index')->with('status', __('World event deleted.'));
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?WorldEvent $existing = null): array
    {
        $data = $request->validate([
            'slug' => ['required', 'string', 'max:255', 'alpha_dash'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'event_type' => ['required', Rule::enum(WorldEventType::class)],
            'scope' => ['required', Rule::enum(WorldEventScope::class)],
            'weight' => ['required', 'integer', 'min:0', 'max:1000'],
            'duration_hours' => ['required', 'integer', 'min:1', 'max:8760'],
            'effect_json' => ['nullable', 'string'],
            'choices_json' => ['nullable', 'string'],
        ]);
        $data['effect'] = json_decode($data['effect_json'] ?: '{}', true) ?: [];
        $data['choices'] = json_decode($data['choices_json'] ?: '[]', true) ?: [];
        unset($data['effect_json'], $data['choices_json']);
        $data['requires_choice'] = $request->boolean('requires_choice');
        $data['is_active'] = $request->boolean('is_active');
        if ($existing === null && empty($data['slug'])) {
            $data['slug'] = Str::slug($data['title']);
        }

        return $data;
    }
}
