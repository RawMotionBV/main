<?php

namespace App\Http\Controllers;

use App\Services\DailyRewardService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class DailyRewardController extends Controller
{
    public function claim(Request $request, DailyRewardService $dailyRewardService): RedirectResponse
    {
        try {
            $dailyRewardService->claim($request->user());
        } catch (ValidationException $exception) {
            return back()->withErrors($exception->errors());
        }

        return back()->with('status', __('Daily stipend transferred to your stockpile.'));
    }
}
