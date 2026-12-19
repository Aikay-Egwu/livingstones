<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\GrowthArea;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Read-only growth view for a member's own account.
 */
class GrowthController extends Controller
{
    /**
     * Show the member's recorded growth across each growth area.
     */
    public function index(Request $request): Response
    {
        $records = $request->user()->growthRecords()
            ->with('area')
            ->orderBy('recorded_on')
            ->get();

        // Group scores per growth area so the portal can chart progress.
        $areas = GrowthArea::orderBy('sort_order')->get()->map(function (GrowthArea $area) use ($records) {
            $areaRecords = $records->where('growth_area_id', $area->id)->values();

            return [
                'id' => $area->id,
                'name' => $area->name,
                'description' => $area->description,
                'latest_score' => $areaRecords->last()?->score,
                'history' => $areaRecords->map(fn ($record) => [
                    'score' => $record->score,
                    'recorded_on' => $record->recorded_on->toDateString(),
                ]),
            ];
        });

        return Inertia::render('portal/growth', [
            'areas' => $areas,
            'maxScore' => 5,
        ]);
    }
}
