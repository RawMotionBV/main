<?php

namespace App\Http\Controllers;

use App\Models\ChangelogRelease;
use App\Services\Changelog\ChangelogCatalog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ChangelogController extends Controller
{
    public function index(Request $request): View
    {
        $latest = ChangelogRelease::query()
            ->published()
            ->with('changeItems')
            ->orderByDesc('release_date')
            ->orderByDesc('id')
            ->first();

        $releases = ChangelogRelease::query()
            ->published()
            ->withCount('changeItems')
            ->orderByDesc('release_date')
            ->orderByDesc('id')
            ->paginate(12);

        $knownIssues = $this->knownIssuesForRelease($latest);

        return view('changelog.index', [
            'releases' => $releases,
            'latest' => $latest,
            'knownIssues' => $knownIssues,
            'legacyEntries' => config('changelog.entries', []),
        ]);
    }

    public function show(ChangelogRelease $changelogRelease): View
    {
        abort_unless($changelogRelease->status === 'published', 404);

        $changelogRelease->load('changeItems');

        $groupedItems = $changelogRelease->changeItems
            ->where('category', '!=', 'known_issue')
            ->groupBy('category');

        $knownIssueItems = $changelogRelease->changeItems->where('category', 'known_issue');

        return view('changelog.show', [
            'release' => $changelogRelease,
            'groupedItems' => $groupedItems,
            'knownIssueItems' => $knownIssueItems,
            'categories' => ChangelogCatalog::categories(),
        ]);
    }

    /**
     * @return list<string>
     */
    private function knownIssuesForRelease(?ChangelogRelease $release): array
    {
        if ($release === null) {
            return [];
        }

        $issues = [];

        if (is_string($release->known_issues) && trim($release->known_issues) !== '') {
            foreach (preg_split('/\r\n|\r|\n/', $release->known_issues) as $line) {
                $line = trim($line);
                if ($line !== '') {
                    $issues[] = $line;
                }
            }
        }

        foreach ($release->changeItems->where('category', 'known_issue') as $item) {
            $issues[] = $item->body;
        }

        return $issues;
    }
}
