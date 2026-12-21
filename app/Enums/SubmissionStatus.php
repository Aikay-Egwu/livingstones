<?php

namespace App\Enums;

/**
 * Lifecycle states of a child's assessment submission.
 */
enum SubmissionStatus: string
{
    case Submitted = 'submitted';
    case Graded = 'graded';

    /**
     * Human readable label for display in the portal and admin console.
     */
    public function label(): string
    {
        return match ($this) {
            self::Submitted => 'Submitted',
            self::Graded => 'Graded',
        };
    }
}
