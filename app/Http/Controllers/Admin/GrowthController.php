<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\GrowthArea;
use App\Models\GrowthRecord;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Record and visualise member growth for the accountability tracker.
 */
class GrowthController extends Controller
{
    /**
     * Show the growth tracker, optionally focused on a single member.
     */
    public function index(Request $request): Response
    {
        $memberId = $request->integer('member') ?: null;
        $member = $memberId ? User::find($memberId) : null;

        $areas = GrowthArea::query()->orderBy('sort_order')->get();

        // Group the selected member's records per area so progress can be charted.
        $records = $member
            ? $member->growthRecords()->with('area')->orderBy('recorded_on')->get()
            : collect();

        return Inertia::render('admin/growth', [
            'areas' => $areas->map(fn (GrowthArea $area) => [
                'id' => $area->id,
                'name' => $area->name,
                'description' => $area->description,
            ]),
            'members' => User::query()
                ->where('role', Role::Parent->value)
                ->orderBy('name')
                ->get(['id', 'name', 'email'])
                ->map(fn (User $user) => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                ]),
            'selectedMember' => $member ? [
                'id' => $member->id,
                'name' => $member->name,
                'email' => $member->email,
            ] : null,
            'progress' => $areas->map(fn (GrowthArea $area) => [
                'area_id' => $area->id,
                'name' => $area->name,
                'latest_score' => optional($records->where('growth_area_id', $area->id)->last())->score,
                'history' => $records->where('growth_area_id', $area->id)->values()->map(fn (GrowthRecord $record) => [
                    'id' => $record->id,
                    'score' => $record->score,
                    'notes' => $record->notes,
                    'recorded_on' => $record->recorded_on->toDateString(),
                ]),
            ]),
            'maxScore' => 5,
        ]);
    }

    /**
     * Store a new growth assessment for a member.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'growth_area_id' => ['required', 'integer', 'exists:growth_areas,id'],
            'score' => ['required', 'integer', 'between:1,5'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'recorded_on' => ['required', 'date'],
        ]);

        $record = GrowthRecord::create([
            ...$validated,
            'recorded_by_id' => $request->user()->id,
        ]);

        Log::info('Growth record created', [
            'record_id' => $record->id,
            'member_id' => $record->user_id,
            'area_id' => $record->growth_area_id,
            'recorded_by_id' => $request->user()->id,
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Growth recorded.')]);

        return back();
    }
}
