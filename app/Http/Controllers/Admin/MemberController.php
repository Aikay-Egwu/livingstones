<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Directory of members and their families for staff oversight.
 */
class MemberController extends Controller
{
    /**
     * Searchable list of members with family and growth summaries.
     */
    public function index(Request $request): Response
    {
        $search = trim($request->string('search')->value());

        $members = User::query()
            ->withCount(['children', 'growthRecords'])
            ->when($search, fn ($query) => $query->where(fn ($query) => $query
                ->where('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")
                ->orWhere('location', 'like', "%{$search}%")))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (User $user) => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role->value,
                'location' => $user->location,
                'whatsapp' => $user->whatsapp,
                'children_count' => $user->children_count,
                'growth_records_count' => $user->growth_records_count,
                'joined_at' => $user->created_at->toDateString(),
            ]);

        return Inertia::render('admin/members', [
            'members' => $members,
            'filters' => ['search' => $search],
        ]);
    }
}
