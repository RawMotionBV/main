<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\HelpArticle;
use App\Models\HelpCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HelpCenterAdminController extends Controller
{
    // ─── Categories ──────────────────────────────────────────────────────────

    public function categoriesIndex(): View
    {
        $categories = HelpCategory::query()
            ->withCount(['articles', 'publishedArticles'])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return view('admin.help.categories.index', compact('categories'));
    }

    public function categoriesCreate(): View
    {
        return view('admin.help.categories.form', ['category' => new HelpCategory]);
    }

    public function categoriesStore(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'description' => 'nullable|string|max:500',
            'icon' => 'nullable|string|max:8',
            'sort_order' => 'nullable|integer|min:0|max:9999',
            'is_active' => 'nullable|boolean',
        ]);

        $data['slug'] = $this->uniqueSlug(HelpCategory::generateSlug($data['name']), null, 'help_categories');
        $data['is_active'] = isset($data['is_active']);
        $data['icon'] = $data['icon'] ?: '◈';
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);

        HelpCategory::create($data);

        return redirect()->route('admin.help.categories.index')->with('success', 'Category created.');
    }

    public function categoriesEdit(HelpCategory $helpCategory): View
    {
        return view('admin.help.categories.form', ['category' => $helpCategory]);
    }

    public function categoriesUpdate(Request $request, HelpCategory $helpCategory): RedirectResponse
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'description' => 'nullable|string|max:500',
            'icon' => 'nullable|string|max:8',
            'sort_order' => 'nullable|integer|min:0|max:9999',
            'is_active' => 'nullable|boolean',
        ]);

        $data['is_active'] = isset($data['is_active']);
        $data['icon'] = $data['icon'] ?: '◈';
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);

        if ($helpCategory->name !== $data['name']) {
            $data['slug'] = $this->uniqueSlug(HelpCategory::generateSlug($data['name']), $helpCategory->id, 'help_categories');
        }

        $helpCategory->update($data);

        return redirect()->route('admin.help.categories.index')->with('success', 'Category updated.');
    }

    public function categoriesDestroy(HelpCategory $helpCategory): RedirectResponse
    {
        if ($helpCategory->articles()->count() > 0) {
            return back()->with('error', 'Cannot delete category with existing articles. Move or delete articles first.');
        }

        $helpCategory->delete();

        return redirect()->route('admin.help.categories.index')->with('success', 'Category deleted.');
    }

    // ─── Articles ─────────────────────────────────────────────────────────────

    public function articlesIndex(Request $request): View
    {
        $categoryFilter = $request->input('category');
        $statusFilter = $request->input('status');

        $articles = HelpArticle::query()
            ->with('helpCategory')
            ->when($categoryFilter, fn ($q) => $q->where('help_category_id', $categoryFilter))
            ->when($statusFilter, fn ($q) => $q->where('status', $statusFilter))
            ->orderBy('help_category_id')
            ->orderBy('sort_order')
            ->orderBy('title')
            ->paginate(30)
            ->withQueryString();

        $categories = HelpCategory::query()->orderBy('sort_order')->get();

        return view('admin.help.articles.index', compact('articles', 'categories', 'categoryFilter', 'statusFilter'));
    }

    public function articlesCreate(): View
    {
        $categories = HelpCategory::query()->where('is_active', true)->orderBy('sort_order')->orderBy('name')->get();

        return view('admin.help.articles.form', [
            'article' => new HelpArticle,
            'categories' => $categories,
        ]);
    }

    public function articlesStore(Request $request): RedirectResponse
    {
        $data = $this->validateArticle($request);
        $data['slug'] = $this->uniqueSlug(HelpArticle::generateSlug($data['title']), null, 'help_articles');
        $this->applyPublishLogic($data);

        HelpArticle::create($data);

        return redirect()->route('admin.help.articles.index')->with('success', 'Article created.');
    }

    public function articlesEdit(HelpArticle $helpArticle): View
    {
        $categories = HelpCategory::query()->where('is_active', true)->orderBy('sort_order')->orderBy('name')->get();

        return view('admin.help.articles.form', [
            'article' => $helpArticle,
            'categories' => $categories,
        ]);
    }

    public function articlesUpdate(Request $request, HelpArticle $helpArticle): RedirectResponse
    {
        $data = $this->validateArticle($request);

        if ($helpArticle->title !== $data['title']) {
            $data['slug'] = $this->uniqueSlug(HelpArticle::generateSlug($data['title']), $helpArticle->id, 'help_articles');
        }

        $this->applyPublishLogic($data, $helpArticle);

        $helpArticle->update($data);

        return redirect()->route('admin.help.articles.index')->with('success', 'Article updated.');
    }

    public function articlesDestroy(HelpArticle $helpArticle): RedirectResponse
    {
        $helpArticle->delete();

        return redirect()->route('admin.help.articles.index')->with('success', 'Article deleted.');
    }

    // ─── Helpers ─────────────────────────────────────────────────────────────

    /**
     * @return array<string, mixed>
     */
    private function validateArticle(Request $request): array
    {
        return $request->validate([
            'help_category_id' => 'required|exists:help_categories,id',
            'title' => 'required|string|max:255',
            'excerpt' => 'nullable|string|max:500',
            'body' => 'required|string',
            'status' => 'required|in:draft,published,archived',
            'sort_order' => 'nullable|integer|min:0|max:9999',
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function applyPublishLogic(array &$data, ?HelpArticle $existing = null): void
    {
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);

        if ($data['status'] === 'published') {
            if ($existing === null || $existing->published_at === null) {
                $data['published_at'] = now();
            }
        } elseif ($data['status'] === 'draft') {
            $data['published_at'] = null;
        }
    }

    private function uniqueSlug(string $base, ?int $excludeId, string $table): string
    {
        $slug = $base;
        $i = 2;

        while (
            \Illuminate\Support\Facades\DB::table($table)
                ->where('slug', $slug)
                ->when($excludeId, fn ($q) => $q->where('id', '!=', $excludeId))
                ->exists()
        ) {
            $slug = $base . '-' . $i++;
        }

        return $slug;
    }
}
