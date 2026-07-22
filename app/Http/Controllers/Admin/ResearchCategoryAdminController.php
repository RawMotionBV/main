<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ResearchCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ResearchCategoryAdminController extends Controller
{
    public function index(): View
    {
        return view('admin.research-categories.index', [
            'categories' => ResearchCategory::query()->orderBy('sort_order')->orderBy('name')->paginate(30),
        ]);
    }

    public function create(): View
    {
        return view('admin.research-categories.form', [
            'category' => new ResearchCategory(['is_active' => true, 'sort_order' => 0]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $category = ResearchCategory::query()->create($this->validated($request));

        return redirect()->route('admin.research-categories.edit', $category)->with('status', __('Research category created.'));
    }

    public function edit(ResearchCategory $researchCategory): View
    {
        return view('admin.research-categories.form', ['category' => $researchCategory]);
    }

    public function update(Request $request, ResearchCategory $researchCategory): RedirectResponse
    {
        $researchCategory->update($this->validated($request));

        return back()->with('status', __('Research category updated.'));
    }

    public function destroy(ResearchCategory $researchCategory): RedirectResponse
    {
        $researchCategory->delete();

        return redirect()->route('admin.research-categories.index')->with('status', __('Research category deleted.'));
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'key' => ['required', 'string', 'max:64'],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:65535'],
        ]);

        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}
