<?php

namespace App\Http\Controllers\Admin;

use App\Models\GameRound;
use App\Models\MessageCampaign;
use App\Services\Messaging\MessageCampaignService;
use App\Services\Messaging\MessageCatalog;
use App\Support\AdminPermission;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class MessageCampaignController extends AdminController
{
    public function index(Request $request): View
    {
        $this->authorizeAdmin(AdminPermission::MESSAGING_VIEW);

        $query = MessageCampaign::query()
            ->with('createdBy:id,name')
            ->orderByDesc('sent_at');

        if ($request->string('category')->toString() !== '') {
            $query->where('category', $request->string('category')->toString());
        }
        if ($request->string('audience_type')->toString() !== '') {
            $query->where('audience_type', $request->string('audience_type')->toString());
        }

        return view('admin.messaging.index', [
            'campaigns' => $query->paginate(20)->withQueryString(),
            'categories' => MessageCatalog::categories(),
            'audienceTypes' => MessageCatalog::audienceTypes(),
            'filters' => [
                'category' => $request->string('category')->toString(),
                'audience_type' => $request->string('audience_type')->toString(),
            ],
        ]);
    }

    public function create(): View
    {
        $this->authorizeAdmin(AdminPermission::MESSAGING_SEND);

        return view('admin.messaging.create', [
            'categories' => MessageCatalog::categories(),
            'audienceTypes' => MessageCatalog::audienceTypes(),
            'activeRound' => Schema::hasTable('game_rounds') ? GameRound::active() : null,
        ]);
    }

    public function store(Request $request, MessageCampaignService $campaigns): RedirectResponse
    {
        $this->authorizeAdmin(AdminPermission::MESSAGING_SEND);

        $data = $request->validate([
            'category' => ['required', 'string', 'in:'.implode(',', MessageCatalog::categories())],
            'title' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string', 'min:8', 'max:5000'],
            'audience_type' => ['required', 'string', 'in:'.implode(',', MessageCatalog::audienceTypes())],
            'specific_users' => ['nullable', 'string', 'max:2000'],
            'is_urgent' => ['nullable', 'boolean'],
        ]);

        $campaign = $campaigns->send($request->user(), [
            ...$data,
            'is_urgent' => $request->boolean('is_urgent'),
            'audience_meta' => $data['audience_type'] === 'specific_users'
                ? ['raw' => $data['specific_users'] ?? '']
                : null,
        ]);

        return redirect()
            ->route('admin.messaging.index')
            ->with('status', __('Message sent to :count players.', ['count' => $campaign->recipient_count]));
    }
}
