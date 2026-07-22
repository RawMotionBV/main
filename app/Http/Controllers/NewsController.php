<?php

namespace App\Http\Controllers;

use App\Enums\ContentArticleType;
use App\Models\ContentArticle;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NewsController extends Controller
{
    public function index(Request $request): View
    {
        $typeFilter = $request->query('content_type');
        if ($typeFilter !== null && $typeFilter !== '') {
            $valid = collect(ContentArticleType::cases())->pluck('value')->all();
            if (! in_array($typeFilter, $valid, true)) {
                $typeFilter = null;
            }
        } else {
            $typeFilter = null;
        }

        $featured = ContentArticle::query()
            ->published()
            ->where('is_featured', true)
            ->when($typeFilter, fn ($q) => $q->where('content_type', $typeFilter))
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->first();

        $articles = ContentArticle::query()
            ->published()
            ->when($typeFilter, fn ($q) => $q->where('content_type', $typeFilter))
            ->when($featured, fn ($q) => $q->where('id', '!=', $featured->id))
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->paginate(12)
            ->withQueryString();

        return view('marketing.news.index', [
            'featured' => $featured,
            'articles' => $articles,
            'typeFilter' => $typeFilter,
            'contentTypes' => ContentArticleType::cases(),
        ]);
    }

    public function show(string $slug): View
    {
        $article = ContentArticle::query()
            ->where('slug', $slug)
            ->firstOrFail();

        abort_unless($article->isPublished(), 404);

        return view('marketing.news.show', compact('article'));
    }
}
