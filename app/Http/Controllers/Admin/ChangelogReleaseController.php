<?php

namespace App\Http\Controllers\Admin;

use App\Models\ChangelogRelease;
use App\Services\Changelog\ChangelogCatalog;
use App\Services\Changelog\ChangelogReleaseService;
use App\Support\AdminPermission;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ChangelogReleaseController extends AdminController
{
    public function index(Request $request): View
    {
        $this->authorizeAdmin(AdminPermission::CHANGELOG_VIEW);

        $status = $request->string('status')->toString();
        $q = trim($request->string('q')->toString());

        $releases = ChangelogRelease::query()
            ->withCount('changeItems')
            ->when($status !== '', fn ($query) => $query->where('status', $status))
            ->when($q !== '', function ($query) use ($q): void {
                $query->where(function ($inner) use ($q): void {
                    $inner->where('title', 'like', '%'.$q.'%')
                        ->orWhere('version_label', 'like', '%'.$q.'%')
                        ->orWhere('slug', 'like', '%'.$q.'%');
                });
            })
            ->orderByDesc('release_date')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.changelog.releases.index', [
            'releases' => $releases,
            'statuses' => ChangelogCatalog::statuses(),
            'filters' => [
                'status' => $status,
                'q' => $q,
            ],
        ]);
    }

    public function create(): View
    {
        $this->authorizeAdmin(AdminPermission::CHANGELOG_MANAGE);

        return view('admin.changelog.releases.form', [
            'release' => new ChangelogRelease([
                'release_date' => now()->toDateString(),
            ]),
            'categories' => ChangelogCatalog::categories(),
        ]);
    }

    public function store(Request $request, ChangelogReleaseService $service): RedirectResponse
    {
        $this->authorizeAdmin(AdminPermission::CHANGELOG_MANAGE);

        [$releaseData, $items] = $this->validatedPayload($request);
        $releaseData['slug'] = $this->uniqueSlug(
            ChangelogRelease::generateSlug($releaseData['version_label'], $releaseData['title']),
            null,
        );

        $release = $service->create($request->user(), $releaseData, $items);

        return redirect()
            ->route('admin.changelog.releases.edit', $release)
            ->with('success', __('Release draft saved.'));
    }

    public function edit(ChangelogRelease $changelogRelease): View
    {
        $this->authorizeAdmin(AdminPermission::CHANGELOG_VIEW);

        $changelogRelease->load('changeItems');

        return view('admin.changelog.releases.form', [
            'release' => $changelogRelease,
            'categories' => ChangelogCatalog::categories(),
        ]);
    }

    public function update(Request $request, ChangelogRelease $changelogRelease, ChangelogReleaseService $service): RedirectResponse
    {
        $this->authorizeAdmin(AdminPermission::CHANGELOG_MANAGE);

        [$releaseData, $items] = $this->validatedPayload($request, $changelogRelease);

        if (
            $changelogRelease->version_label !== $releaseData['version_label']
            || $changelogRelease->title !== $releaseData['title']
        ) {
            $releaseData['slug'] = $this->uniqueSlug(
                ChangelogRelease::generateSlug($releaseData['version_label'], $releaseData['title']),
                $changelogRelease->id,
            );
        }

        $service->update($changelogRelease, $request->user(), $releaseData, $items);

        return back()->with('success', __('Release updated.'));
    }

    public function publish(Request $request, ChangelogRelease $changelogRelease, ChangelogReleaseService $service): RedirectResponse
    {
        $this->authorizeAdmin(AdminPermission::CHANGELOG_MANAGE);

        $request->validate([
            'confirm' => ['required', 'accepted'],
        ]);

        if ($changelogRelease->status === 'published') {
            return back()->with('success', __('Release is already published.'));
        }

        $service->publish($changelogRelease, $request->user());

        return back()->with('success', __('Release published to players.'));
    }

    public function destroy(Request $request, ChangelogRelease $changelogRelease, ChangelogReleaseService $service): RedirectResponse
    {
        $this->authorizeAdmin(AdminPermission::CHANGELOG_MANAGE);

        $service->delete($changelogRelease, $request->user());

        return redirect()
            ->route('admin.changelog.releases.index')
            ->with('success', __('Release deleted.'));
    }

    /**
     * @return array{0: array<string, mixed>, 1: list<array<string, mixed>>}
     */
    private function validatedPayload(Request $request, ?ChangelogRelease $existing = null): array
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'version_label' => ['required', 'string', 'max:64'],
            'release_date' => ['required', 'date'],
            'summary' => ['nullable', 'string', 'max:5000'],
            'known_issues' => ['nullable', 'string', 'max:10000'],
            'show_in_whats_new' => ['nullable', 'boolean'],
            'whats_new_summary' => ['nullable', 'string', 'max:2000'],
            'whats_new_highlights_json' => ['nullable', 'string'],
            'items' => ['nullable', 'array'],
            'items.*.category' => ['required_with:items.*.body', 'string', 'in:'.implode(',', ChangelogCatalog::categories())],
            'items.*.body' => ['nullable', 'string', 'max:5000'],
            'items.*.sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'items.*.feature_suggestion_id' => ['nullable', 'integer', 'exists:feature_suggestions,id'],
        ]);

        $releaseData = [
            'title' => $validated['title'],
            'version_label' => $validated['version_label'],
            'release_date' => $validated['release_date'],
            'summary' => $validated['summary'] ?? null,
            'known_issues' => $validated['known_issues'] ?? null,
            'show_in_whats_new' => $request->boolean('show_in_whats_new'),
            'whats_new_summary' => $validated['whats_new_summary'] ?? null,
            'whats_new_highlights' => $this->decodeHighlightsJson($validated['whats_new_highlights_json'] ?? null),
        ];

        if ($existing !== null) {
            $releaseData['status'] = $existing->status;
            $releaseData['published_at'] = $existing->published_at;
        }

        /** @var list<array<string, mixed>> $items */
        $items = array_values($validated['items'] ?? []);

        return [$releaseData, $items];
    }

    private function uniqueSlug(string $base, ?int $excludeId): string
    {
        $slug = Str::slug($base);
        if ($slug === '') {
            $slug = 'release';
        }

        $candidate = $slug;
        $i = 2;

        while (
            DB::table('changelog_releases')
                ->where('slug', $candidate)
                ->when($excludeId, fn ($q) => $q->where('id', '!=', $excludeId))
                ->exists()
        ) {
            $candidate = $slug.'-'.$i++;
        }

        return $candidate;
    }

    /**
     * @return list<array<string, mixed>>|null
     */
    private function decodeHighlightsJson(?string $json): ?array
    {
        if ($json === null || trim($json) === '') {
            return null;
        }

        $decoded = json_decode($json, true);
        if (! is_array($decoded)) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'whats_new_highlights_json' => [__('Must be a valid JSON array.')],
            ]);
        }

        return $decoded;
    }
}
