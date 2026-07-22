<?php

namespace App\Services\Changelog;

use App\Models\ChangelogRelease;
use App\Models\User;
use App\Services\Admin\AdminAudit;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class ChangelogReleaseService
{
    /**
     * @param  array<string, mixed>  $releaseData
     * @param  list<array<string, mixed>>  $items
     */
    public function create(User $admin, array $releaseData, array $items): ChangelogRelease
    {
        return DB::transaction(function () use ($admin, $releaseData, $items): ChangelogRelease {
            $releaseData['created_by_user_id'] = $admin->id;
            $releaseData['status'] = 'draft';
            $releaseData['published_at'] = null;

            $release = ChangelogRelease::query()->create($releaseData);
            $this->syncChangeItems($release, $items);

            AdminAudit::log(
                $admin,
                'changelog.release.create',
                __('Created changelog release :version', ['version' => $release->version_label]),
                'changelog',
                ['release_id' => $release->id, 'slug' => $release->slug],
            );

            return $release->load('changeItems');
        });
    }

    /**
     * @param  array<string, mixed>  $releaseData
     * @param  list<array<string, mixed>>  $items
     */
    public function update(ChangelogRelease $release, User $admin, array $releaseData, array $items): ChangelogRelease
    {
        return DB::transaction(function () use ($release, $admin, $releaseData, $items): ChangelogRelease {
            $previousHighlight = (bool) $release->show_in_whats_new;

            $release->update($releaseData);
            $this->syncChangeItems($release, $items);

            AdminAudit::log(
                $admin,
                'changelog.release.update',
                __('Updated changelog release :version', ['version' => $release->version_label]),
                'changelog',
                ['release_id' => $release->id, 'status' => $release->status],
            );

            if ($previousHighlight !== (bool) $release->show_in_whats_new) {
                AdminAudit::log(
                    $admin,
                    $release->show_in_whats_new ? 'changelog.whats_new_enabled' : 'changelog.whats_new_disabled',
                    $release->show_in_whats_new
                        ? __('Enabled What\'s New highlight for :version', ['version' => $release->version_label])
                        : __('Disabled What\'s New highlight for :version', ['version' => $release->version_label]),
                    'changelog',
                    ['release_id' => $release->id],
                );
            }

            return $release->fresh(['changeItems']);
        });
    }

    public function publish(ChangelogRelease $release, User $admin): ChangelogRelease
    {
        return DB::transaction(function () use ($release, $admin): ChangelogRelease {
            $release->update([
                'status' => 'published',
                'published_at' => $release->published_at ?? now(),
            ]);

            AdminAudit::log(
                $admin,
                'changelog.release.publish',
                __('Published changelog release :version', ['version' => $release->version_label]),
                'changelog',
                ['release_id' => $release->id, 'slug' => $release->slug],
            );

            if ($release->show_in_whats_new) {
                AdminAudit::log(
                    $admin,
                    'changelog.whats_new_enabled',
                    __('What\'s New highlight active for published release :version', ['version' => $release->version_label]),
                    'changelog',
                    ['release_id' => $release->id],
                );
            }

            return $release->fresh(['changeItems']);
        });
    }

    public function delete(ChangelogRelease $release, User $admin): void
    {
        DB::transaction(function () use ($release, $admin): void {
            $meta = ['release_id' => $release->id, 'slug' => $release->slug];
            $version = $release->version_label;

            $release->delete();

            AdminAudit::log(
                $admin,
                'changelog.release.delete',
                __('Deleted changelog release :version', ['version' => $version]),
                'changelog',
                $meta,
            );
        });
    }

    /**
     * @param  list<array<string, mixed>>  $items
     */
    public function syncChangeItems(ChangelogRelease $release, array $items): void
    {
        $release->changeItems()->delete();

        foreach ($items as $index => $item) {
            $body = trim((string) ($item['body'] ?? ''));
            if ($body === '') {
                continue;
            }

            $release->changeItems()->create([
                'category' => $item['category'],
                'title' => Str::limit($body, 255, ''),
                'body' => $body,
                'sort_order' => (int) ($item['sort_order'] ?? $index),
                'feature_suggestion_id' => ! empty($item['feature_suggestion_id']) ? (int) $item['feature_suggestion_id'] : null,
            ]);
        }
    }
}
