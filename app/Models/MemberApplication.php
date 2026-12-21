<?php

namespace App\Models;

use Database\Factories\MemberApplicationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

/**
 * A parent's membership application, reviewed by staff.
 *
 * @property int $id
 * @property int|null $user_id
 * @property string|null $email
 * @property string|null $gender
 * @property string|null $notes
 * @property string $status
 * @property-read int|null $children_count
 * @property-read User|null $user
 */
#[Fillable(['user_id', 'email', 'gender', 'notes', 'status'])]
class MemberApplication extends Model
{
    /** @use HasFactory<MemberApplicationFactory> */
    use HasFactory;

    public const STATUS_PENDING = 'pending';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    /**
     * The parent account this application belongs to.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Children registered by the applying parent.
     *
     * @return HasManyThrough<Child, User, $this>
     */
    public function children(): HasManyThrough
    {
        return $this->hasManyThrough(Child::class, User::class);
    }

    /**
     * Applications that have not yet been reviewed.
     *
     * @param  Builder<MemberApplication>  $query
     * @return Builder<MemberApplication>
     */
    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PENDING);
    }
}
