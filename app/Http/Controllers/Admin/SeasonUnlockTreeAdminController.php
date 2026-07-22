<?php

namespace App\Http\Controllers\Admin;

use App\Enums\SeasonEntityType;
use App\Enums\SeasonUnlockTreeCategory;
use App\Models\SeasonUnlockNode;
use App\Models\SeasonUnlockTree;
use App\Support\AdminPermission;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Support\Str;

class SeasonUnlockTreeAdminController extends AdminController
{
    public function index(): View
    {
        $this->authorizeAdmin(AdminPermission::BALANCE_MANAGE);

        return view('admin.season.unlocks.trees', [
            'trees' => SeasonUnlockTree::query()->withCount('nodes')->orderBy('sort_order')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorizeAdmin(AdminPermission::BALANCE_MANAGE);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['nullable', 'string', 'max:120'],
            'category' => ['required', 'string'],
            'description' => ['nullable', 'string', 'max:2000'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]);

        SeasonUnlockTree::query()->create([
            'name' => $data['name'],
            'slug' => $data['slug'] ?? Str::slug($data['name']),
            'category' => SeasonUnlockTreeCategory::from($data['category']),
            'description' => $data['description'] ?? null,
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'is_active' => true,
        ]);

        return back()->with('status', __('Unlock tree created.'));
    }

    public function edit(SeasonUnlockTree $seasonUnlockTree): View
    {
        $this->authorizeAdmin(AdminPermission::BALANCE_MANAGE);

        $seasonUnlockTree->load(['nodes' => fn ($q) => $q->orderBy('sort_order')]);

        return view('admin.season.unlocks.tree-edit', [
            'tree' => $seasonUnlockTree,
            'entityTypes' => SeasonEntityType::cases(),
            'nodes' => $seasonUnlockTree->nodes,
        ]);
    }

    public function storeNode(Request $request, SeasonUnlockTree $seasonUnlockTree): RedirectResponse
    {
        $this->authorizeAdmin(AdminPermission::BALANCE_MANAGE);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['nullable', 'string', 'max:120'],
            'parent_id' => ['nullable', 'integer', 'exists:season_unlock_nodes,id'],
            'description' => ['nullable', 'string', 'max:2000'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'linked_entity_type' => ['nullable', 'string'],
            'linked_entity_id' => ['nullable', 'integer', 'min:1'],
        ]);

        SeasonUnlockNode::query()->create([
            'season_unlock_tree_id' => $seasonUnlockTree->id,
            'parent_id' => $data['parent_id'] ?? null,
            'name' => $data['name'],
            'slug' => $data['slug'] ?? Str::slug($data['name']),
            'description' => $data['description'] ?? null,
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'linked_entity_type' => isset($data['linked_entity_type']) && $data['linked_entity_type'] !== ''
                ? SeasonEntityType::from($data['linked_entity_type'])
                : null,
            'linked_entity_id' => $data['linked_entity_id'] ?? null,
            'is_active' => true,
        ]);

        return back()->with('status', __('Unlock node added.'));
    }

    public function destroyNode(SeasonUnlockNode $seasonUnlockNode): RedirectResponse
    {
        $this->authorizeAdmin(AdminPermission::BALANCE_MANAGE);

        $treeId = $seasonUnlockNode->season_unlock_tree_id;
        $seasonUnlockNode->delete();

        return redirect()->route('admin.season-unlocks.edit', $treeId)->with('status', __('Node removed.'));
    }
}
