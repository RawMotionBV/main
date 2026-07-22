<?php

namespace App\Http\Controllers;

use App\Models\FeatureSuggestion;
use App\Services\Suggestions\FeatureSuggestionCatalog;
use App\Services\Suggestions\FeatureSuggestionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FeatureSuggestionController extends Controller
{
    public function index(Request $request): View
    {
        $sort = $request->string('sort')->toString() === 'recent' ? 'recent' : 'votes';

        $query = FeatureSuggestion::query()
            ->playerVisible()
            ->with('user:id,name');

        if ($sort === 'recent') {
            $query->orderByDesc('created_at');
        } else {
            $query->orderByDesc('vote_count')->orderByDesc('created_at');
        }

        return view('suggestions.index', [
            'suggestions' => $query->paginate(15)->withQueryString(),
            'sort' => $sort,
            'categories' => FeatureSuggestionCatalog::categories(),
        ]);
    }

    public function create(): View
    {
        return view('suggestions.create', [
            'categories' => FeatureSuggestionCatalog::categories(),
        ]);
    }

    public function store(Request $request, FeatureSuggestionService $suggestions): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'summary' => ['nullable', 'string', 'max:500'],
            'description' => ['required', 'string', 'min:24', 'max:8000'],
            'category' => ['required', 'string', 'in:'.implode(',', FeatureSuggestionCatalog::categories())],
            'disclaimer_ack' => ['accepted'],
        ], [
            'disclaimer_ack.accepted' => __('Please acknowledge the submission guidelines.'),
        ]);

        $suggestion = $suggestions->createFromPlayer($request->user(), $data);

        return redirect()
            ->route('suggestions.show', $suggestion)
            ->with('status', __('Your suggestion has been submitted. Other commanders can vote to help us prioritize.'));
    }

    public function show(Request $request, FeatureSuggestion $featureSuggestion): View|RedirectResponse
    {
        if ($featureSuggestion->status === 'duplicate' && $featureSuggestion->duplicate_of_id !== null) {
            $canonical = $featureSuggestion->duplicateOf;
            if ($canonical !== null && $canonical->visibility === 'public') {
                return redirect()
                    ->route('suggestions.show', $canonical)
                    ->with('status', __('This suggestion was merged into a similar idea.'));
            }
        }

        if ($featureSuggestion->visibility === 'hidden' && $featureSuggestion->user_id !== $request->user()->id) {
            abort(404);
        }

        $hasVoted = $featureSuggestion->votes()
            ->where('user_id', $request->user()->id)
            ->exists();

        return view('suggestions.show', [
            'suggestion' => $featureSuggestion->load(['user:id,name', 'duplicateOf']),
            'hasVoted' => $hasVoted,
            'canVote' => $featureSuggestion->acceptsVotes(),
        ]);
    }

    public function vote(Request $request, FeatureSuggestion $featureSuggestion, FeatureSuggestionService $suggestions): RedirectResponse
    {
        try {
            $suggestions->vote($featureSuggestion, $request->user());
        } catch (\Illuminate\Validation\ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return back()->with('status', __('Vote recorded. Thank you for helping prioritize development.'));
    }

    public function unvote(Request $request, FeatureSuggestion $featureSuggestion, FeatureSuggestionService $suggestions): RedirectResponse
    {
        $suggestions->unvote($featureSuggestion, $request->user());

        return back()->with('status', __('Your vote was removed.'));
    }

    public function roadmap(): View
    {
        $grouped = [];
        foreach (FeatureSuggestionCatalog::roadmapStatuses() as $status) {
            $grouped[$status] = FeatureSuggestion::query()
                ->playerVisible()
                ->where('status', $status)
                ->orderByDesc('admin_priority')
                ->orderByDesc('vote_count')
                ->get();
        }

        return view('suggestions.roadmap', [
            'grouped' => $grouped,
            'statuses' => FeatureSuggestionCatalog::roadmapStatuses(),
        ]);
    }
}
