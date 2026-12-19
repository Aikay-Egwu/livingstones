<?php

namespace App\Models;

use Database\Factories\ChildFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * A child registered under a parent account.
 *
 * @property int $id
 * @property int $user_id
 * @property string $first_name
 * @property string $last_name
 * @property string $age_group
 * @property Carbon|null $date_of_birth
 * @property string|null $whatsapp
 * @property string|null $notes
 */
#[Fillable(['user_id', 'first_name', 'last_name', 'date_of_birth', 'age_group', 'whatsapp', 'notes'])]
class Child extends Model
{
    /** @use HasFactory<ChildFactory> */
    use HasFactory, SoftDeletes;

    /**
     * Cast date fields to Carbon instances.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
        ];
    }

    /**
     * The parent account this child belongs to.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Full display name.
     */
    public function fullName(): string
    {
        return trim("{$this->first_name} {$this->last_name}");
    }
}
