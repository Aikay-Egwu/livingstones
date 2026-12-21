<?php

namespace Tests\Fixtures;

use App\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;

/**
 * Minimal auditable model bound to the users table for exercising the audit pipeline.
 */
final class AuditFixture extends Model
{
    use Auditable;

    protected $table = 'users';

    protected $guarded = [];
}
