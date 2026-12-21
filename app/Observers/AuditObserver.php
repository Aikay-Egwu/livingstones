<?php

namespace App\Observers;

use App\Actions\RecordAuditLog;
use Illuminate\Database\Eloquent\Model;

/**
 * Writes an audit entry whenever an audited model is created, updated, or deleted.
 */
class AuditObserver
{
    /** Attribute names that must never be written to the audit trail. */
    private const SENSITIVE = [
        'password',
        'remember_token',
        'two_factor_secret',
        'two_factor_recovery_codes',
    ];

    public function __construct(private readonly RecordAuditLog $audit) {}

    /**
     * Log a newly created record.
     */
    public function created(Model $model): void
    {
        $this->audit->handle('created', $model, $this->sanitize($model->getAttributes()));
    }

    /**
     * Log the attributes that changed on an update.
     */
    public function updated(Model $model): void
    {
        $this->audit->handle('updated', $model, $this->sanitize($model->getChanges()));
    }

    /**
     * Log a deleted record.
     */
    public function deleted(Model $model): void
    {
        $this->audit->handle('deleted', $model, []);
    }

    /**
     * Replace sensitive values with a redaction marker before logging.
     *
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    private function sanitize(array $attributes): array
    {
        foreach ($attributes as $key => $value) {
            if (in_array($key, self::SENSITIVE, true) || str_ends_with($key, '_secret') || str_ends_with($key, '_token')) {
                $attributes[$key] = '[redacted]';
            }
        }

        return $attributes;
    }
}
