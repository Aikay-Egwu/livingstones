<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\Notification;

uses(RefreshDatabase::class);

test('the database notification channel stores notifications for a user', function () {
    $user = User::factory()->create();

    // An in-memory notification proves the database channel and table are wired.
    $notification = new class extends Notification
    {
        /** @return array<int, string> */
        public function via(object $notifiable): array
        {
            return ['database'];
        }

        /** @return array<string, string> */
        public function toArray(object $notifiable): array
        {
            return ['message' => 'Hello'];
        }
    };

    $user->notify($notification);

    expect($user->notifications()->count())->toBe(1)
        ->and($user->unreadNotifications()->count())->toBe(1);
});
