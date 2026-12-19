<?php

namespace App\Models;

use Database\Factories\MemberApplicationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * A public membership application awaiting review by staff.
 *
 * @property int $id
 * @property string $child_full_name
 * @property string $age_group
 * @property string $status
 */
#[Fillable([
    'child_full_name', 'age_group', 'location', 'submitted_by_name',
    'submitter_relationship', 'email', 'parent_whatsapp', 'child_whatsapp',
    'commitment', 'notes', 'status',
])]
class MemberApplication extends Model
{
    /** @use HasFactory<MemberApplicationFactory> */
    use HasFactory;

    public const STATUS_PENDING = 'pending';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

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
