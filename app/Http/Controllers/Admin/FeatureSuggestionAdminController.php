<?php

namespace App\Http\Controllers\Admin;

use App\Models\FeatureSuggestion;
use App\Services\Suggestions\FeatureSuggestionCatalog;
use App\Services\Suggestions\FeatureSuggestionService;
use App\Support\AdminPermission;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FeatureSuggestionAdminController extends AdminController
{
    public function index(Request $request): View
    {
        $this->authorizeAdmin(AdminPermission::SUGGESTIONS_VIEW);

        $filters = [
            'status' => $request->string('status')->toString(),
            'category' => $request->string('category')->toString(),
            'visibility' => $request->string('visibility')->toString(),
            'sort' => $request->string('sort')->toString() === 'votes' ? 'votes' : 'recent',
        ];

        $query = FeatureSuggestion::query()->with('user:id,name,email');

        if ($filters['status'] !== '') {
            $query->where('status', $filters['status']);
        }
        if ($filters['category'] !== '') {
            $query->where('category', $filters['category']);
        }
        if ($filters['visibility'] !== '') {
            $query->where('visibility', $filters['visibility']);
        }

        if ($filters['sort'] === 'votes') {
            $query->orderByDesc('vote_count')->orderByDesc('created_at');
        } else {
            $query->orderByDesc('created_at');
        }

        return view('admin.suggestions.index', [
            'suggestions' => $query->paginate(20)->withQueryString(),
            'filters' => $filters,
            'statuses' => FeatureSuggestionCatalog::statuses(),
            'categories' => FeatureSuggestionCatalog::categories(),
            'visibilities' => FeatureSuggestionCatalog::visibilities(),
        ]);
    }

    public function show(FeatureSuggestion $featureSuggestion): View
    {
        $this->authorizeAdmin(AdminPermission::SUGGESTIONS_VIEW);

        $mergeTargets = FeatureSuggestion::query()
            ->where('id', '!=', $featureSuggestion->id)
            ->whereNotIn('status', ['duplicate', 'declined'])
            ->orderByDesc('vote_count')
            ->limit(100)
            ->get(['id', 'title', 'slug', 'vote_count']);

        return view('admin.suggestions.show', [
            'suggestion' => $featureSuggestion->load(['user', 'duplicateOf']),
            'mergeTargets' => $mergeTargets,
            'statuses' => FeatureSuggestionCatalog::statuses(),
            'categories' => FeatureSuggestionCatalog::categories(),
            'visibilities' => FeatureSuggestionCatalog::visibilities(),
        ]);
    }

    public function update(Request $request, FeatureSuggestion $featureSuggestion, FeatureSuggestionService $suggestions): RedirectResponse
    {
        $this->authorizeAdmin(AdminPermission::SUGGESTIONS_MANAGE);

        $data = $request->validate([
            'status' => ['required', 'string', 'in:'.implode(',', FeatureSuggestionCatalog::statuses())],
            'category' => ['required', 'string', 'in:'.implode(',', FeatureSuggestionCatalog::categories())],
            'visibility' => ['required', 'string', 'in:'.implode(',', FeatureSuggestionCatalog::visibilities())],
            'admin_notes' => ['nullable', 'string', 'max:5000'],
            'admin_priority' => ['nullable', 'integer', 'min:1', 'max:5'],
            'duplicate_of_id' => ['nullable', 'integer', 'exists:feature_suggestions,id'],
        ]);

        $suggestions->adminUpdate($featureSuggestion, $request->user(), $data);

        return back()->with('status', __('Suggestion updated.'));
    }

    public function hide(Request $request, FeatureSuggestion $featureSuggestion, FeatureSuggestionService $suggestions): RedirectResponse
    {
        $this->authorizeAdmin(AdminPermission::SUGGESTIONS_MANAGE);

        $suggestions->hide($featureSuggestion, $request->user());

        return back()->with('status', __('Suggestion hidden from players.'));
    }
}
