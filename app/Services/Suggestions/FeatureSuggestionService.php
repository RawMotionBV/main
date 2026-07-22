<?php

namespace App\Services\Suggestions;

use App\Models\FeatureSuggestion;
use App\Models\FeatureSuggestionVote;
use App\Models\User;
use App\Services\Admin\AdminAudit;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class FeatureSuggestionService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function createFromPlayer(User $user, array $data): FeatureSuggestion
    {
        return FeatureSuggestion::query()->create([
            'user_id' => $user->id,
            'title' => $data['title'],
            'slug' => $this->uniqueSlugFromTitle($data['title']),
            'summary' => $data['summary'] ?: null,
            'description' => $data['description'],
            'category' => $data['category'],
            'status' => 'new',
            'vote_count' => 0,
            'visibility' => 'public',
        ]);
    }

    public function vote(FeatureSuggestion $suggestion, User $user): FeatureSuggestion
    {
        return DB::transaction(function () use ($suggestion, $user): FeatureSuggestion {
            $locked = FeatureSuggestion::query()->lockForUpdate()->findOrFail($suggestion->id);

            if (! $locked->acceptsVotes()) {
                throw ValidationException::withMessages([
                    'vote' => [__('This suggestion is not open for voting.')],
                ]);
            }

            $created = FeatureSuggestionVote::query()->firstOrCreate([
                'feature_suggestion_id' => $locked->id,
                'user_id' => $user->id,
            ]);

            if ($created->wasRecentlyCreated) {
                $locked->increment('vote_count');
            }

            return $locked->fresh();
        });
    }

    public function unvote(FeatureSuggestion $suggestion, User $user): FeatureSuggestion
    {
        return DB::transaction(function () use ($suggestion, $user): FeatureSuggestion {
            $locked = FeatureSuggestion::query()->lockForUpdate()->findOrFail($suggestion->id);

            $deleted = FeatureSuggestionVote::query()
                ->where('feature_suggestion_id', $locked->id)
                ->where('user_id', $user->id)
                ->delete();

            if ($deleted > 0 && $locked->vote_count > 0) {
                $locked->decrement('vote_count');
            }

            return $locked->fresh();
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function adminUpdate(FeatureSuggestion $suggestion, User $admin, array $data): FeatureSuggestion
    {
        return DB::transaction(function () use ($suggestion, $admin, $data): FeatureSuggestion {
            $locked = FeatureSuggestion::query()->lockForUpdate()->findOrFail($suggestion->id);
            $oldStatus = $locked->status;
            $oldDuplicateOf = $locked->duplicate_of_id;
            $oldVisibility = $locked->visibility;

            $duplicateOfId = $data['duplicate_of_id'] ?: null;
            if ($duplicateOfId !== null && (int) $duplicateOfId === $locked->id) {
                throw ValidationException::withMessages([
                    'duplicate_of_id' => [__('A suggestion cannot be a duplicate of itself.')],
                ]);
            }

            $status = $data['status'];
            if ($duplicateOfId !== null) {
                $status = 'duplicate';
            }

            $locked->update([
                'status' => $status,
                'category' => $data['category'],
                'visibility' => $data['visibility'],
                'admin_notes' => $data['admin_notes'] ?: null,
                'admin_priority' => $data['admin_priority'] ?: null,
                'duplicate_of_id' => $duplicateOfId,
            ]);

            if ($oldStatus !== $status || $oldDuplicateOf !== $duplicateOfId || $oldVisibility !== $data['visibility']) {
                AdminAudit::log(
                    $admin,
                    'suggestions.update',
                    __('Updated feature suggestion #:id', ['id' => $locked->id]),
                    'feature_suggestions',
                    [
                        'suggestion_id' => $locked->id,
                        'old_status' => $oldStatus,
                        'new_status' => $status,
                        'duplicate_of_id' => $duplicateOfId,
                    ],
                );
            }

            return $locked->fresh(['user', 'duplicateOf']);
        });
    }

    public function hide(FeatureSuggestion $suggestion, User $admin): FeatureSuggestion
    {
        return $this->adminUpdate($suggestion, $admin, [
            'status' => $suggestion->status,
            'category' => $suggestion->category,
            'visibility' => 'hidden',
            'admin_notes' => $suggestion->admin_notes,
            'admin_priority' => $suggestion->admin_priority,
            'duplicate_of_id' => $suggestion->duplicate_of_id,
        ]);
    }

    public function uniqueSlugFromTitle(string $title, ?int $exceptId = null): string
    {
        $base = Str::slug($title);
        if ($base === '') {
            $base = 'suggestion';
        }

        $slug = $base;
        $suffix = 2;

        while (
            FeatureSuggestion::query()
                ->where('slug', $slug)
                ->when($exceptId !== null, fn ($query) => $query->where('id', '!=', $exceptId))
                ->exists()
        ) {
            $slug = $base.'-'.$suffix;
            $suffix++;
        }

        return $slug;
    }
}
