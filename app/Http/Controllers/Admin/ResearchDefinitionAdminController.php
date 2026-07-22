<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ResearchCategory;
use App\Models\ResearchDefinition;
use App\Services\Research\ResearchPrerequisiteValidator;
use App\Support\ResourceMap;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ResearchDefinitionAdminController extends Controller
{
    public function index(): View
    {
        return view('admin.research-definitions.index', [
            'definitions' => ResearchDefinition::query()
                ->with('category:id,name')
                ->orderBy('sort_order')
                ->orderBy('title')
                ->paginate(20),
        ]);
    }

    public function create(): View
    {
        return view('admin.research-definitions.form', [
            'definition' => new ResearchDefinition(['is_active' => true, 'build_seconds' => 3600]),
            'categories' => $this->categoryOptions(),
            'allResearches' => $this->researchOptions(),
        ]);
    }

    public function store(Request $request, ResearchPrerequisiteValidator $validator): RedirectResponse
    {
        $data = $this->validated($request);
        $prerequisiteIds = $this->prerequisiteIdsFromRequest($request);

        $definition = ResearchDefinition::query()->create($data);
        $validator->assertValid($definition, $prerequisiteIds);
        $definition->syncPrerequisites($prerequisiteIds);

        return redirect()->route('admin.research-definitions.edit', $definition)->with('status', __('Research definition created.'));
    }

    public function edit(ResearchDefinition $researchDefinition): View
    {
        $researchDefinition->load('prerequisites:id,title');

        return view('admin.research-definitions.form', [
            'definition' => $researchDefinition,
            'categories' => $this->categoryOptions(),
            'allResearches' => $this->researchOptions($researchDefinition->id),
        ]);
    }

    public function update(Request $request, ResearchDefinition $researchDefinition, ResearchPrerequisiteValidator $validator): RedirectResponse
    {
        $data = $this->validated($request);
        $prerequisiteIds = $this->prerequisiteIdsFromRequest($request);

        $validator->assertValid($researchDefinition, $prerequisiteIds);
        $researchDefinition->update($data);
        $researchDefinition->syncPrerequisites($prerequisiteIds);

        return back()->with('status', __('Research definition updated.'));
    }

    public function destroy(ResearchDefinition $researchDefinition): RedirectResponse
    {
        $researchDefinition->delete();

        return redirect()->route('admin.research-definitions.index')->with('status', __('Research definition deleted.'));
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'key' => ['required', 'string', 'max:120'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'research_category_id' => ['nullable', 'integer', 'exists:research_categories,id'],
            'build_seconds' => ['required', 'integer', 'min:0', 'max:5256000'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:65535'],
            'effect_json' => ['nullable', 'string'],
            ...collect(ResourceMap::keys())->mapWithKeys(fn (string $key) => [
                'cost_'.$key => ['nullable', 'integer', 'min:0'],
            ])->all(),
        ]);

        $costs = [];
        foreach (ResourceMap::keys() as $resourceKey) {
            $amount = (int) ($data['cost_'.$resourceKey] ?? 0);
            if ($amount > 0) {
                $costs[$resourceKey] = $amount;
            }
            unset($data['cost_'.$resourceKey]);
        }

        $data['cost_json'] = $costs;
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
        $data['is_active'] = $request->boolean('is_active');
        $data['research_category_id'] = $data['research_category_id'] ?? null;

        $effectRaw = trim((string) ($data['effect_json'] ?? ''));
        if ($effectRaw === '') {
            $data['effect_json'] = null;
        } else {
            $decoded = json_decode($effectRaw, true);
            if (! is_array($decoded)) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'effect_json' => __('Effect JSON must be valid JSON.'),
                ]);
            }
            $data['effect_json'] = $decoded;
        }

        return $data;
    }

    /**
     * @return list<int>
     */
    private function prerequisiteIdsFromRequest(Request $request): array
    {
        $raw = $request->input('prerequisite_research_ids', []);

        return array_values(array_unique(array_map('intval', is_array($raw) ? $raw : [])));
    }

    /**
     * @return list<array{id: int, title: string}>
     */
    private function categoryOptions(): array
    {
        return ResearchCategory::query()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn (ResearchCategory $c) => ['id' => $c->id, 'name' => $c->name])
            ->all();
    }

    /**
     * @return list<array{id: int, title: string, key: string}>
     */
    private function researchOptions(?int $excludeId = null): array
    {
        return ResearchDefinition::query()
            ->when($excludeId !== null, fn ($q) => $q->where('id', '!=', $excludeId))
            ->orderBy('title')
            ->get(['id', 'title', 'key'])
            ->map(fn (ResearchDefinition $d) => ['id' => $d->id, 'title' => $d->title, 'key' => $d->key])
            ->all();
    }
}
