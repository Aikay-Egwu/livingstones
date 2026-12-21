<?php

namespace App\Actions;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Persists a single audit trail entry for a security- or data-changing action.
 */
class RecordAuditLog
{
    /**
     * Write an audit entry, defaulting the actor to the authenticated user.
     *
     * @param  array<string, mixed>  $changes
     */
    public function handle(string $action, ?Model $subject = null, array $changes = [], ?Model $actor = null): AuditLog
    {
        $actor ??= Auth::user();
        $request = app(Request::class);

        return AuditLog::create([
            'actor_type' => $actor?->getMorphClass(),
            'actor_id' => $actor?->getKey(),
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'action' => $action,
            'changes' => $changes,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);
    }
}
