<?php

namespace App\Http\Controllers\Admin;

use App\Enums\LiveOpsCalendarItemStatus;
use App\Enums\LiveOpsCalendarItemType;
use App\Models\ChangelogRelease;
use App\Models\GameRound;
use App\Models\LiveOpsCalendarItem;
use App\Models\MessageCampaign;
use App\Models\WorldEvent;
use App\Services\Admin\AdminAudit;
use App\Services\LiveOps\LiveOpsCalendarService;
use App\Support\AdminPermission;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LiveOpsCalendarController extends AdminController
{
    public function index(Request $request, LiveOpsCalendarService $calendar): View
    {
        $this->authorizeAdmin(AdminPermission::LIVEOPS_VIEW);

        $filters = [
            'type' => $request->string('type')->toString(),
            'status' => $request->string('status')->toString(),
            'from' => $request->string('from')->toString(),
            'to' => $request->string('to')->toString(),
            'include_past' => $request->boolean('include_past'),
        ];

        $data = $calendar->indexData($filters);

        return view('admin.live-ops.index', [
            ...$data,
            'types' => LiveOpsCalendarItemType::cases(),
            'statuses' => LiveOpsCalendarItemStatus::cases(),
        ]);
    }

    public function create(): View
    {
        $this->authorizeAdmin(AdminPermission::LIVEOPS_MANAGE);

        return view('admin.live-ops.form', [
            'item' => new LiveOpsCalendarItem([
                'status' => LiveOpsCalendarItemStatus::Draft,
                'start_at' => now()->addDay()->startOfHour(),
            ]),
            'types' => LiveOpsCalendarItemType::cases(),
            'statuses' => LiveOpsCalendarItemStatus::cases(),
            'linkOptions' => $this->linkOptions(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorizeAdmin(AdminPermission::LIVEOPS_MANAGE);

        $data = $this->validated($request);
        $data['created_by_user_id'] = $request->user()->id;

        $item = LiveOpsCalendarItem::query()->create($data);

        AdminAudit::log(
            $request->user(),
            'liveops.create',
            __('Created live-ops calendar item ":title"', ['title' => $item->title]),
            'liveops',
            ['item_id' => $item->id, 'type' => $item->type->value, 'status' => $item->status->value],
        );

        return redirect()
            ->route('admin.live-ops.edit', $item)
            ->with('status', __('Calendar item created.'));
    }

    public function show(LiveOpsCalendarItem $liveOpsCalendarItem): View
    {
        $this->authorizeAdmin(AdminPermission::LIVEOPS_VIEW);

        $liveOpsCalendarItem->load(['createdBy:id,name', 'gameRound', 'changelogRelease', 'messageCampaign', 'worldEvent']);

        return view('admin.live-ops.show', [
            'item' => $liveOpsCalendarItem,
        ]);
    }

    public function edit(LiveOpsCalendarItem $liveOpsCalendarItem): View
    {
        $this->authorizeAdmin(AdminPermission::LIVEOPS_MANAGE);

        return view('admin.live-ops.form', [
            'item' => $liveOpsCalendarItem,
            'types' => LiveOpsCalendarItemType::cases(),
            'statuses' => LiveOpsCalendarItemStatus::cases(),
            'linkOptions' => $this->linkOptions(),
        ]);
    }

    public function update(Request $request, LiveOpsCalendarItem $liveOpsCalendarItem): RedirectResponse
    {
        $this->authorizeAdmin(AdminPermission::LIVEOPS_MANAGE);

        $previousStatus = $liveOpsCalendarItem->status->value;
        $data = $this->validated($request, $liveOpsCalendarItem);
        $liveOpsCalendarItem->update($data);

        AdminAudit::log(
            $request->user(),
            'liveops.update',
            __('Updated live-ops calendar item ":title"', ['title' => $liveOpsCalendarItem->title]),
            'liveops',
            ['item_id' => $liveOpsCalendarItem->id],
        );

        if ($previousStatus !== $liveOpsCalendarItem->status->value) {
            AdminAudit::log(
                $request->user(),
                'liveops.status_change',
                __('Live-ops item ":title" status :from → :to', [
                    'title' => $liveOpsCalendarItem->title,
                    'from' => $previousStatus,
                    'to' => $liveOpsCalendarItem->status->value,
                ]),
                'liveops',
                ['item_id' => $liveOpsCalendarItem->id, 'from' => $previousStatus, 'to' => $liveOpsCalendarItem->status->value],
            );
        }

        return back()->with('status', __('Calendar item updated.'));
    }

    public function destroy(Request $request, LiveOpsCalendarItem $liveOpsCalendarItem): RedirectResponse
    {
        $this->authorizeAdmin(AdminPermission::LIVEOPS_MANAGE);

        $title = $liveOpsCalendarItem->title;
        $id = $liveOpsCalendarItem->id;
        $liveOpsCalendarItem->delete();

        AdminAudit::log(
            $request->user(),
            'liveops.delete',
            __('Deleted live-ops calendar item ":title"', ['title' => $title]),
            'liveops',
            ['item_id' => $id],
        );

        return redirect()
            ->route('admin.live-ops.index')
            ->with('status', __('Calendar item deleted.'));
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?LiveOpsCalendarItem $existing = null): array
    {
        $rules = [
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'alpha_dash', Rule::unique('live_ops_calendar_items', 'slug')->ignore($existing?->id)],
            'type' => ['required', Rule::enum(LiveOpsCalendarItemType::class)],
            'start_at' => ['required', 'date'],
            'end_at' => ['nullable', 'date', 'after_or_equal:start_at'],
            'status' => ['required', Rule::enum(LiveOpsCalendarItemStatus::class)],
            'description' => ['nullable', 'string'],
            'internal_notes' => ['nullable', 'string'],
            'is_internal' => ['nullable', 'boolean'],
        ];

        if (Schema::hasTable('game_rounds')) {
            $rules['game_round_id'] = ['nullable', 'integer', 'exists:game_rounds,id'];
        }
        if (Schema::hasTable('changelog_releases')) {
            $rules['changelog_release_id'] = ['nullable', 'integer', 'exists:changelog_releases,id'];
        }
        if (Schema::hasTable('message_campaigns')) {
            $rules['message_campaign_id'] = ['nullable', 'integer', 'exists:message_campaigns,id'];
        }
        if (Schema::hasTable('world_events')) {
            $rules['world_event_id'] = ['nullable', 'integer', 'exists:world_events,id'];
        }

        $data = $request->validate($rules);
        $data['is_internal'] = $request->boolean('is_internal');

        if (empty($data['slug'] ?? null) && $existing === null) {
            $data['slug'] = Str::slug($data['title']).'-'.Str::random(4);
        } elseif (($data['slug'] ?? '') === '') {
            $data['slug'] = null;
        }

        foreach (['game_round_id', 'changelog_release_id', 'message_campaign_id', 'world_event_id'] as $fk) {
            if (! array_key_exists($fk, $rules)) {
                unset($data[$fk]);
            } elseif (($data[$fk] ?? null) === null || $data[$fk] === '') {
                $data[$fk] = null;
            }
        }

        return $data;
    }

    /**
     * @return array{
     *     gameRounds?: \Illuminate\Support\Collection,
     *     changelogReleases?: \Illuminate\Support\Collection,
     *     messageCampaigns?: \Illuminate\Support\Collection,
     *     worldEvents?: \Illuminate\Support\Collection,
     * }
     */
    private function linkOptions(): array
    {
        $options = [];

        if (Schema::hasTable('game_rounds')) {
            $options['gameRounds'] = GameRound::query()->orderByDesc('start_at')->limit(50)->get(['id', 'name', 'sequence', 'start_at']);
        }
        if (Schema::hasTable('changelog_releases')) {
            $options['changelogReleases'] = ChangelogRelease::query()->orderByDesc('published_at')->limit(50)->get(['id', 'title', 'published_at']);
        }
        if (Schema::hasTable('message_campaigns')) {
            $options['messageCampaigns'] = MessageCampaign::query()->orderByDesc('sent_at')->limit(50)->get(['id', 'title', 'sent_at']);
        }
        if (Schema::hasTable('world_events')) {
            $options['worldEvents'] = WorldEvent::query()->orderBy('title')->limit(100)->get(['id', 'title']);
        }

        return $options;
    }
}
