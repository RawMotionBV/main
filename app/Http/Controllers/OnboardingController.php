<?php

namespace App\Http\Controllers;

use App\Services\OnboardingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Validation\ValidationException;

class OnboardingController extends Controller
{
    public function acknowledge(Request $request, OnboardingService $onboardingService): RedirectResponse
    {
        try {
            $onboardingService->acknowledge(
                $request->user(),
                $request->validate(['step' => ['required', 'string']])['step'],
            );
        } catch (ValidationException $exception) {
            return back()->withErrors($exception->errors());
        }

        $profile = $request->user()->playerProfile;

        if ($onboardingService->isActive($profile)) {
            return back()->with('status', __('Training step complete. Next objective unlocked.'));
        }

        return back()->with('status', __('Training brief complete. Commendation bonus added to your stockpile.'));
    }

    public function skip(Request $request, OnboardingService $onboardingService): RedirectResponse
    {
        $onboardingService->skip($request->user());

        return back()->with('status', __('Training brief skipped. You can reopen it from Command anytime.'));
    }

    public function guide(OnboardingService $onboardingService): View
    {
        return view('onboarding.guide', [
            'steps' => $this->guideSteps(),
            'onboardingActive' => $onboardingService->isActive(auth()->user()?->playerProfile),
        ]);
    }

    /**
     * @return list<array{title: string, body: string}>
     */
    private function guideSteps(): array
    {
        return [
            [
                'title' => __('Resource ledger'),
                'body' => __('Track credits, iron, crystal, and gas on Command before spending on mining or missions.'),
            ],
            [
                'title' => __('Extraction ops'),
                'body' => __('Run mining actions for materials. One shared cooldown applies to all mining.'),
            ],
            [
                'title' => __('Fleet status'),
                'body' => __('Keep hulls idle and repaired. Damaged ships cannot fight until restored.'),
            ],
            [
                'title' => __('Mission board'),
                'body' => __('Accept contracts, wait for the timer, then complete debrief for rewards.'),
            ],
            [
                'title' => __('Signal log'),
                'body' => __('Review recent events to understand outcomes, cooldowns, and progression.'),
            ],
            [
                'title' => __('Sector context'),
                'body' => __('Sector focus boosts mining types. Travel via Map when you outgrow your starter lane.'),
            ],
        ];
    }
}
