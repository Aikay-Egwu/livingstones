<?php

namespace App\Models;

use App\Enums\ModerationAction as ModerationActionEnum;
use Database\Factories\ModerationActionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A single recorded moderation decision on a member account.
 *
 * @property int $id
 * @property int $user_id
 * @property ModerationActionEnum $action
 * @property string|null $reason
 * @property Carbon|null $ends_at
 * @property int|null $actor_id
 * @property Carbon $created_at
 */
#[Fillable(['user_id', 'action', 'reason', 'ends_at', 'actor_id'])]
class ModerationAction extends Model
{
    /** @use HasFactory<ModerationActionFactory> */
    use HasFactory;

    /** The log is immutable: only a creation timestamp is stored. */
    public const UPDATED_AT = null;

    /**
     * Cast the action enum and timestamps.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'action' => ModerationActionEnum::class,
            'ends_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    /**
     * The account the action was taken against.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The administrator who made the decision.
     *
     * @return BelongsTo<User, $this>
     */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
