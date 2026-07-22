<?php

namespace App\Http\Controllers;

use App\Models\HelpArticle;
use App\Models\HelpCategory;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HelpCenterController extends Controller
{
    public function index(Request $request): View
    {
        $query = $request->input('q', '');

        $categories = HelpCategory::query()
            ->where('is_active', true)
            ->withCount(['publishedArticles'])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        if ($query !== '') {
            $articles = HelpArticle::query()
                ->where('status', 'published')
                ->where(function ($q) use ($query) {
                    $q->where('title', 'like', '%' . $query . '%')
                        ->orWhere('excerpt', 'like', '%' . $query . '%')
                        ->orWhere('body', 'like', '%' . $query . '%');
                })
                ->with('helpCategory')
                ->orderBy('sort_order')
                ->orderBy('title')
                ->limit(30)
                ->get();
        } else {
            $articles = collect();
        }

        return view('help.index', compact('categories', 'articles', 'query'));
    }

    public function category(HelpCategory $helpCategory): View
    {
        abort_unless($helpCategory->is_active, 404);

        $articles = $helpCategory->publishedArticles()
            ->orderBy('sort_order')
            ->orderBy('title')
            ->get();

        $categories = HelpCategory::query()
            ->where('is_active', true)
            ->withCount(['publishedArticles'])
            ->orderBy('sort_order')
            ->get();

        return view('help.category', compact('helpCategory', 'articles', 'categories'));
    }

    public function article(string $slug): View
    {
        $article = HelpArticle::query()
            ->where('slug', $slug)
            ->where('status', 'published')
            ->with('helpCategory')
            ->firstOrFail();

        $article->incrementViews();

        $relatedArticles = HelpArticle::query()
            ->where('help_category_id', $article->help_category_id)
            ->where('status', 'published')
            ->where('id', '!=', $article->id)
            ->orderBy('sort_order')
            ->limit(5)
            ->get();

        return view('help.article', compact('article', 'relatedArticles'));
    }
}
