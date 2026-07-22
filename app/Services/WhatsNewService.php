<?php

namespace App\Services;

use App\Models\ChangelogRelease;
use App\Models\User;
use App\Models\WhatsNewAcknowledgement;
use Illuminate\Support\Collection;

class WhatsNewService
{
    private const MAX_BULLETS = 5;

    /**
     * @return array<string, mixed>|null
     */
    public function getPendingHighlightForUser(User $user): ?array
    {
        $release = ChangelogRelease::query()
            ->published()
            ->where('show_in_whats_new', true)
            ->whereDoesntHave('acknowledgements', fn ($query) => $query->where('user_id', $user->id))
            ->orderByDesc('release_date')
            ->orderByDesc('id')
            ->first();

        if ($release === null) {
            return null;
        }

        return $this->presentRelease($release);
    }

    public function dismiss(User $user, int $releaseId): void
    {
        WhatsNewAcknowledgement::query()->updateOrCreate(
            [
                'user_id' => $user->id,
                'changelog_release_id' => $releaseId,
            ],
            ['dismissed_at' => now()],
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function presentRelease(ChangelogRelease $release): array
    {
        $release->loadMissing('changeItems');

        $summary = $release->whats_new_summary
            ?: ($release->summary ?: '');

        return [
            'release_id' => $release->id,
            'slug' => $release->slug,
            'title' => $release->title,
            'summary' => $summary,
            'bullets' => $this->bulletsForRelease($release),
            'detail_url' => route('changelog.show', $release),
            'published_label' => $release->release_date?->format('Y-m-d'),
        ];
    }

    /**
     * @return list<array{type: string, title: string, body: string|null}>
     */
    private function bulletsForRelease(ChangelogRelease $release): array
    {
        $highlights = $release->whats_new_highlights;

        if (is_array($highlights) && $highlights !== []) {
            return $this->normalizeHighlights(collect($highlights));
        }

        /** @var Collection<int, \App\Models\ChangelogChangeItem> $items */
        $items = $release->changeItems->where('category', '!=', 'known_issue');

        if ($items->isEmpty()) {
            return [];
        }

        $picked = collect();
        foreach ($items->groupBy('category') as $categoryItems) {
            $item = $categoryItems->sortBy('sort_order')->first();
            if ($item !== null) {
                $picked->push($item);
            }
            if ($picked->count() >= self::MAX_BULLETS) {
                break;
            }
        }

        if ($picked->count() < self::MAX_BULLETS) {
            foreach ($items->sortBy(['category', 'sort_order']) as $item) {
                if ($picked->contains('id', $item->id)) {
                    continue;
                }
                $picked->push($item);
                if ($picked->count() >= self::MAX_BULLETS) {
                    break;
                }
            }
        }

        return $picked->take(self::MAX_BULLETS)->map(fn ($item) => [
            'type' => $item->category,
            'title' => $item->body,
            'body' => null,
        ])->values()->all();
    }

    /**
     * @param  Collection<int, mixed>  $highlights
     * @return list<array{type: string, title: string, body: string|null}>
     */
    private function normalizeHighlights(Collection $highlights): array
    {
        return $highlights
            ->take(self::MAX_BULLETS)
            ->map(function ($row) {
                if (! is_array($row)) {
                    return null;
                }

                $title = trim((string) ($row['title'] ?? ''));
                if ($title === '') {
                    return null;
                }

                return [
                    'type' => (string) ($row['type'] ?? 'update'),
                    'title' => $title,
                    'body' => isset($row['body']) ? (string) $row['body'] : null,
                ];
            })
            ->filter()
            ->values()
            ->all();
    }
}
