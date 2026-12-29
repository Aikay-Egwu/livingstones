<?php

namespace App\Models;

use App\Concerns\Auditable;
use Carbon\CarbonInterface;
use Database\Factories\ChildFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Carbon;

/**
 * A child registered under a parent account.
 *
 * @property int $id
 * @property int $user_id
 * @property string $first_name
 * @property string $last_name
 * @property string|null $username
 * @property string|null $password
 * @property string $age_group
 * @property Carbon|null $date_of_birth
 * @property int|null $class_id
 * @property string|null $whatsapp
 * @property string|null $notes
 */
#[Fillable(['user_id', 'first_name', 'last_name', 'username', 'password', 'date_of_birth', 'age_group', 'class_id', 'whatsapp', 'notes'])]
#[Hidden(['password', 'remember_token'])]
class Child extends Authenticatable
{
    /** @use HasFactory<ChildFactory> */
    use Auditable, HasFactory, SoftDeletes;

    /** Age groups supported by the ministry, aligned with the 3–16 eligibility range. */
    public const AGE_GROUPS = ['3-4', '5-8', '9-12', '13-16'];

    /**
     * Cast date fields to Carbon instances.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
            'password' => 'hashed',
        ];
    }

    /**
     * Keep the stored age group consistent with the date of birth.
     */
    protected static function booted(): void
    {
        static::saving(function (Child $child): void {
            if ($child->date_of_birth !== null) {
                $child->age_group = self::ageGroupFor($child->date_of_birth);
            }
        });
    }

    /**
     * Map a date of birth to the ministry age group.
     */
    public static function ageGroupFor(CarbonInterface $dateOfBirth): string
    {
        $age = $dateOfBirth->age;

        return match (true) {
            $age <= 4 => '3-4',
            $age <= 8 => '5-8',
            $age <= 12 => '9-12',
            default => '13-16',
        };
    }

    /**
     * The picker and validation share the same inclusive date bounds.
     *
     * @return array{min: string, max: string}
     */
    public static function dateOfBirthBounds(): array
    {
        return [
            'min' => today()->subYears(17)->addDay()->toDateString(),
            // Exclude the whole year three years back, not just dates after today.
            'max' => today()->subYears(3)->startOfYear()->subDay()->toDateString(),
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
     * The class this child is assigned to.
     *
     * @return BelongsTo<ClassRoom, $this>
     */
    public function classRoom(): BelongsTo
    {
        return $this->belongsTo(ClassRoom::class, 'class_id');
    }

    /**
     * Assessments this child has submitted.
     *
     * @return HasMany<AssessmentSubmission, $this>
     */
    public function submissions(): HasMany
    {
        return $this->hasMany(AssessmentSubmission::class);
    }

    /**
     * Academic records logged for this child.
     *
     * @return HasMany<AcademicRecord, $this>
     */
    public function academicRecords(): HasMany
    {
        return $this->hasMany(AcademicRecord::class);
    }

    /**
     * Habit marks recorded for this child on the accountability tracker.
     *
     * @return HasMany<HabitMark, $this>
     */
    public function habitMarks(): HasMany
    {
        return $this->hasMany(HabitMark::class);
    }

    /**
     * Monthly tracker photos uploaded for this child.
     *
     * @return HasMany<TrackerSubmission, $this>
     */
    public function trackerSubmissions(): HasMany
    {
        return $this->hasMany(TrackerSubmission::class);
    }

    /**
     * Payments made for this child.
     *
     * @return HasMany<ChildPayment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(ChildPayment::class);
    }

    /**
     * Expired-payment reminders sent for this child.
     *
     * @return HasMany<PaymentReminder, $this>
     */
    public function paymentReminders(): HasMany
    {
        return $this->hasMany(PaymentReminder::class);
    }

    /**
     * Personal notes the student has written against teachings.
     *
     * @return HasMany<TeachingNote, $this>
     */
    public function teachingNotes(): HasMany
    {
        return $this->hasMany(TeachingNote::class);
    }

    /**
     * Teachings delivered to the class this child belongs to.
     *
     * @return BelongsToMany<Teaching, $this>
     */
    public function teachings(): BelongsToMany
    {
        return $this->belongsToMany(Teaching::class, 'class_teaching', 'class_id', 'teaching_id', 'class_id');
    }

    /**
     * Daily habit tasks assigned to the class this child belongs to.
     *
     * @return BelongsToMany<Habit, $this>
     */
    public function habits(): BelongsToMany
    {
        return $this->belongsToMany(Habit::class, 'class_habit', 'class_id', 'habit_id', 'class_id');
    }

    /**
     * Whether the child has been given login credentials by their parent.
     */
    public function hasLogin(): bool
    {
        return $this->username !== null && $this->password !== null;
    }

    /**
     * Full display name.
     */
    public function fullName(): string
    {
        return trim("{$this->first_name} {$this->last_name}");
    }
}
