<?php

namespace App\Concerns;

use App\Observers\AuditObserver;
use Illuminate\Database\Eloquent\Model;

/**
 * Records create, update, and delete events for a model to the audit log.
 *
 * @phpstan-require-extends Model
 */
trait Auditable
{
    /**
     * Attach the audit observer to the model's lifecycle events.
     */
    public static function bootAuditable(): void
    {
        $observer = app(AuditObserver::class);

        static::created(fn (Model $model) => $observer->created($model));
        static::updated(fn (Model $model) => $observer->updated($model));
        static::deleted(fn (Model $model) => $observer->deleted($model));
    }
}
