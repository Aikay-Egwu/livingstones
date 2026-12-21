<?php

namespace App\Listeners;

use App\Actions\RecordAuditLog;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Events\Dispatcher;

/**
 * Records sign-in and sign-out events, which do not change a model and so are
 * not captured by the Auditable trait's create/update/delete hooks.
 */
class AuthEventSubscriber
{
    public function __construct(private readonly RecordAuditLog $audit) {}

    /**
     * Audit a successful sign-in.
     */
    public function handleLogin(Login $event): void
    {
        $this->record('auth.login', $event->user);
    }

    /**
     * Audit a sign-out.
     */
    public function handleLogout(Logout $event): void
    {
        $this->record('auth.logout', $event->user);
    }

    /**
     * Register the listeners for the subscriber.
     */
    public function subscribe(Dispatcher $events): void
    {
        $events->listen(Login::class, [self::class, 'handleLogin']);
        $events->listen(Logout::class, [self::class, 'handleLogout']);
    }

    /**
     * Write an audit entry for the actor, passing the user explicitly since the
     * session guard may already be cleared when these events fire.
     */
    private function record(string $action, mixed $user): void
    {
        if ($user instanceof Model) {
            $this->audit->handle($action, $user, [], $user);
        }
    }
}
