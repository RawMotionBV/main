<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ContentArticleType;
use App\Http\Controllers\Controller;
use App\Models\ContentArticle;
use App\Services\Admin\AdminAudit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ContentArticleController extends Controller
{
    public function index(Request $request): View
    {
        $statusFilter = $request->input('status');
        $typeFilter = $request->input('content_type');

        $articles = ContentArticle::query()
            ->with('author')
            ->when($statusFilter, fn ($q) => $q->where('status', $statusFilter))
            ->when($typeFilter, fn ($q) => $q->where('content_type', $typeFilter))
            ->orderByDesc('updated_at')
            ->paginate(20)
            ->withQueryString();

        return view('admin.content-articles.index', [
            'articles' => $articles,
            'statusFilter' => $statusFilter,
            'typeFilter' => $typeFilter,
            'contentTypes' => ContentArticleType::cases(),
        ]);
    }

    public function create(): View
    {
        return view('admin.content-articles.create', [
            'article' => new ContentArticle([
                'status' => 'draft',
                'content_type' => ContentArticleType::News,
                'is_featured' => false,
            ]),
            'contentTypes' => ContentArticleType::cases(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['slug'] = $this->uniqueSlug(ContentArticle::generateSlug($data['title']), null);
        $data['author_user_id'] = $request->user()->id;

        $this->applyPublishLogic($data, null);

        if ($request->hasFile('featured_image')) {
            $data['featured_image_path'] = $request->file('featured_image')->store('content', 'public');
        }

        $article = ContentArticle::query()->create($data);

        if ($article->status === 'published') {
            $this->auditPublish($request, $article);
        }

        return redirect()->route('admin.content-articles.edit', $article)->with('status', __('Article created.'));
    }

    public function edit(ContentArticle $contentArticle): View
    {
        return view('admin.content-articles.edit', [
            'article' => $contentArticle,
            'contentTypes' => ContentArticleType::cases(),
        ]);
    }

    public function update(Request $request, ContentArticle $contentArticle): RedirectResponse
    {
        $wasPublished = $contentArticle->status === 'published';

        $data = $this->validated($request);

        if ($contentArticle->title !== $data['title']) {
            $data['slug'] = $this->uniqueSlug(ContentArticle::generateSlug($data['title']), $contentArticle->id);
        }

        $this->applyPublishLogic($data, $contentArticle);

        if ($request->boolean('remove_featured_image') && $contentArticle->featured_image_path) {
            Storage::disk('public')->delete($contentArticle->featured_image_path);
            $data['featured_image_path'] = null;
        }

        if ($request->hasFile('featured_image')) {
            if ($contentArticle->featured_image_path) {
                Storage::disk('public')->delete($contentArticle->featured_image_path);
            }
            $data['featured_image_path'] = $request->file('featured_image')->store('content', 'public');
        }

        $contentArticle->update($data);

        if ($data['status'] === 'published' && ! $wasPublished) {
            $this->auditPublish($request, $contentArticle->fresh());
        }

        return back()->with('status', __('Article updated.'));
    }

    public function destroy(ContentArticle $contentArticle): RedirectResponse
    {
        if ($contentArticle->featured_image_path) {
            Storage::disk('public')->delete($contentArticle->featured_image_path);
        }

        $contentArticle->delete();

        return redirect()->route('admin.content-articles.index')->with('status', __('Article deleted.'));
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'excerpt' => ['nullable', 'string', 'max:500'],
            'body' => ['required', 'string'],
            'content_type' => ['required', Rule::enum(ContentArticleType::class)],
            'category' => ['nullable', 'string', 'max:120'],
            'status' => ['required', 'in:draft,published'],
            'published_at' => ['nullable', 'date'],
            'is_featured' => ['nullable', 'boolean'],
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:500'],
            'changelog_release_id' => ['nullable', 'integer', 'min:1'],
            'featured_image' => ['nullable', 'image', 'max:4096'],
            'remove_featured_image' => ['nullable', 'boolean'],
        ]);

        $data['is_featured'] = $request->boolean('is_featured');

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function applyPublishLogic(array &$data, ?ContentArticle $existing): void
    {
        if ($data['status'] === 'published') {
            if (empty($data['published_at'])) {
                if ($existing === null || $existing->published_at === null) {
                    $data['published_at'] = now();
                } elseif ($existing->published_at !== null) {
                    unset($data['published_at']);
                }
            }
        } else {
            $data['published_at'] = null;
        }
    }

    private function uniqueSlug(string $base, ?int $excludeId): string
    {
        $slug = $base;
        $i = 2;

        while (
            ContentArticle::query()
                ->where('slug', $slug)
                ->when($excludeId, fn ($q) => $q->where('id', '!=', $excludeId))
                ->exists()
        ) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }

    private function auditPublish(Request $request, ContentArticle $article): void
    {
        AdminAudit::log(
            $request->user(),
            'content.publish',
            __('Published content article ":title"', ['title' => $article->title]),
            'content',
            [
                'content_article_id' => $article->id,
                'slug' => $article->slug,
                'content_type' => $article->content_type->value,
            ],
        );
    }
}
