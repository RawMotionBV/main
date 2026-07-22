<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\GameSetting;
use App\Support\GalacticSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GameSettingController extends Controller
{
    public function index(): View
    {
        $settings = GameSetting::query()->orderBy('group')->orderBy('label')->get()->groupBy('group');

        return view('admin.game-settings.index', compact('settings'));
    }

    public function update(Request $request): RedirectResponse
    {
        $payload = $request->validate([
            'values' => ['required', 'array'],
            'values.*' => ['nullable'],
        ]);

        foreach ($payload['values'] as $id => $raw) {
            $setting = GameSetting::query()->find($id);
            if (! $setting) {
                continue;
            }
            $value = match ($setting->value_type) {
                'boolean' => filter_var($raw, FILTER_VALIDATE_BOOLEAN),
                'integer' => (int) $raw,
                'float' => (float) $raw,
                default => (string) $raw,
            };
            $setting->update(['value' => ['v' => $value]]);
        }

        GalacticSettings::forgetCache();

        return back()->with('status', __('Settings saved.'));
    }
}
