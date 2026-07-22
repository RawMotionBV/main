<?php

namespace App\Http\Controllers;

use App\Services\WhatsNewService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class WhatsNewController extends Controller
{
    public function dismiss(Request $request, WhatsNewService $whatsNewService): RedirectResponse
    {
        $data = $request->validate([
            'changelog_release_id' => ['required', 'integer', 'exists:changelog_releases,id'],
        ]);

        $whatsNewService->dismiss($request->user(), (int) $data['changelog_release_id']);

        return back();
    }
}
