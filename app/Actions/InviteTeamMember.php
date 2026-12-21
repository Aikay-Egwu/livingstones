<?php

namespace App\Actions;

use App\Enums\Role;
use App\Models\User;
use App\Notifications\StaffAccountCreatedNotification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

/**
 * Provisions a staff or administrator account and emails the invitee a
 * password-set link, instead of an administrator choosing a password.
 */
class InviteTeamMember
{
    /**
     * Create the account with the chosen role and send the invitation.
     */
    public function handle(string $name, string $email, Role $role, User $inviter): User
    {
        $user = new User;

        // Email ownership is proven by receiving the invite, so the account is
        // created verified. The random password is unusable until the invitee
        // follows the link and sets their own.
        $user->forceFill([
            'name' => $name,
            'email' => $email,
            'password' => Str::random(40),
            'role' => $role,
            'invited_by_id' => $inviter->id,
            'invited_at' => now(),
            'email_verified_at' => now(),
        ])->save();

        // Reuse the password broker so the invite honours the reset token expiry.
        $token = Password::broker()->createToken($user);

        $user->notify(new StaffAccountCreatedNotification($token, $inviter->name));

        return $user;
    }
}
