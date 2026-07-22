<?php

namespace App\Http\Controllers\Admin;

use App\Enums\SeasonEntityType;
use App\Models\SeasonEntityPointValue;
use App\Services\Season\SeasonEntityPointService;
use App\Support\AdminPermission;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SeasonEntityPointAdminController extends AdminController
{
    public function index(): View
    {
        $this->authorizeAdmin(AdminPermission::BALANCE_MANAGE);

        return view('admin.season.points.index', [
            'rows' => SeasonEntityPointValue::query()->orderBy('entity_type')->orderBy('label')->paginate(40),
            'entityTypes' => SeasonEntityType::cases(),
        ]);
    }

    public function store(Request $request, SeasonEntityPointService $points): RedirectResponse
    {
        $this->authorizeAdmin(AdminPermission::BALANCE_MANAGE);

        $data = $request->validate([
            'entity_type' => ['required', 'string'],
            'entity_id' => ['nullable', 'integer', 'min:1'],
            'entity_key' => ['nullable', 'string', 'max:128'],
            'points' => ['required', 'integer'],
            'points_per_level' => ['nullable', 'integer'],
            'label' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        SeasonEntityPointValue::query()->create([
            ...$data,
            'entity_type' => SeasonEntityType::from($data['entity_type']),
            'is_active' => $request->boolean('is_active', true),
        ]);

        $points->forgetCache();

        return back()->with('status', __('Point value saved.'));
    }

    public function update(Request $request, SeasonEntityPointValue $seasonEntityPoint, SeasonEntityPointService $points): RedirectResponse
    {
        $this->authorizeAdmin(AdminPermission::BALANCE_MANAGE);

        $data = $request->validate([
            'points' => ['required', 'integer'],
            'points_per_level' => ['nullable', 'integer'],
            'label' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $seasonEntityPoint->update([
            ...$data,
            'is_active' => $request->boolean('is_active', true),
        ]);

        $points->forgetCache();

        return back()->with('status', __('Point value updated.'));
    }

    public function destroy(SeasonEntityPointValue $seasonEntityPoint, SeasonEntityPointService $points): RedirectResponse
    {
        $this->authorizeAdmin(AdminPermission::BALANCE_MANAGE);

        $seasonEntityPoint->delete();
        $points->forgetCache();

        return back()->with('status', __('Point value removed.'));
    }
}
