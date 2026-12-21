<?php

namespace App\Models;

use App\Concerns\Auditable;
use App\Enums\Role;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;

/**
 * @property int $id
 * @property string|null $stripe_customer_id
 * @property string $name
 * @property string $email
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property Role $role
 * @property string|null $gender
 * @property string|null $phone
 * @property string|null $whatsapp
 * @property string|null $location
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property int|null $invited_by_id
 * @property Carbon|null $invited_at
 * @property Carbon|null $deactivated_at
 * @property Carbon|null $suspended_until
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'email', 'password', 'gender', 'phone', 'whatsapp', 'location'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail, PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use Auditable, HasFactory, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => Role::class,
            'two_factor_confirmed_at' => 'datetime',
            'invited_at' => 'datetime',
            'deactivated_at' => 'datetime',
            'suspended_until' => 'datetime',
        ];
    }

    /**
     * Children registered under this parent account.
     *
     * @return HasMany<Child, $this>
     */
    public function children(): HasMany
    {
        return $this->hasMany(Child::class);
    }

    /**
     * Growth assessments recorded for this member.
     *
     * @return HasMany<GrowthRecord, $this>
     */
    public function growthRecords(): HasMany
    {
        return $this->hasMany(GrowthRecord::class);
    }

    /**
     * Membership subscriptions held by this member.
     *
     * @return HasMany<Subscription, $this>
     */
    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    /**
     * The member's current live membership, if any.
     */
    public function activeSubscription(): ?Subscription
    {
        return $this->subscriptions()
            ->whereIn('stripe_status', ['active', 'trialing'])
            ->latest()
            ->first();
    }

    /**
     * Cards saved for this member.
     *
     * @return HasMany<PaymentMethod, $this>
     */
    public function paymentMethods(): HasMany
    {
        return $this->hasMany(PaymentMethod::class);
    }

    /**
     * Payments this member has made for their children.
     *
     * @return HasMany<ChildPayment, $this>
     */
    public function childPayments(): HasMany
    {
        return $this->hasMany(ChildPayment::class);
    }

    /**
     * Whether the account holds the administrator role.
     */
    public function isAdmin(): bool
    {
        return $this->role === Role::Admin;
    }

    /**
     * Whether the account can manage content and member data (staff or admin).
     */
    public function canManageContent(): bool
    {
        return $this->role->canManage();
    }

    /**
     * Whether the account has been deactivated by an administrator.
     */
    public function isDeactivated(): bool
    {
        return $this->deactivated_at !== null;
    }

    /**
     * Whether the account is currently suspended. A suspension with a past
     * `suspended_until` has automatically expired.
     */
    public function isSuspended(): bool
    {
        return $this->suspended_until !== null && $this->suspended_until->isFuture();
    }

    /**
     * Moderation decisions recorded against this account.
     *
     * @return HasMany<ModerationAction, $this>
     */
    public function moderationActions(): HasMany
    {
        return $this->hasMany(ModerationAction::class);
    }

    /**
     * The administrator who invited this staff or admin account.
     *
     * @return BelongsTo<User, $this>
     */
    public function invitedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'invited_by_id');
    }

    /**
     * Staff and admin accounts provisioned by this administrator.
     *
     * @return HasMany<User, $this>
     */
    public function invitedMembers(): HasMany
    {
        return $this->hasMany(User::class, 'invited_by_id');
    }
}
