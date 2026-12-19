<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Http\Requests\Portal\StoreChildRequest;
use App\Http\Requests\Portal\UpdateChildRequest;
use App\Models\Child;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Manage the children registered under a parent account.
 */
class ChildController extends Controller
{
    use AuthorizesRequests;

    /**
     * List the parent's registered children.
     */
    public function index(Request $request): Response
    {
        return Inertia::render('portal/children', [
            'children' => $request->user()->children()
                ->orderBy('first_name')
                ->get()
                ->map(fn (Child $child) => [
                    'id' => $child->id,
                    'first_name' => $child->first_name,
                    'last_name' => $child->last_name,
                    'age_group' => $child->age_group,
                    'date_of_birth' => $child->date_of_birth?->toDateString(),
                    'whatsapp' => $child->whatsapp,
                    'notes' => $child->notes,
                ]),
        ]);
    }

    /**
     * Register a new child under the parent account.
     */
    public function store(StoreChildRequest $request): RedirectResponse
    {
        $child = $request->user()->children()->create($request->validated());

        Log::info('Child registered via portal', [
            'child_id' => $child->id,
            'user_id' => $request->user()->id,
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Child added.')]);

        return back();
    }

    /**
     * Update an existing child profile.
     */
    public function update(UpdateChildRequest $request, Child $child): RedirectResponse
    {
        $this->authorize('update', $child);

        $child->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Child updated.')]);

        return back();
    }

    /**
     * Remove a child profile.
     */
    public function destroy(Child $child): RedirectResponse
    {
        $this->authorize('delete', $child);

        $child->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Child removed.')]);

        return back();
    }
}
