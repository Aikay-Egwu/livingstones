<?php

namespace App\Enums;

/**
 * The kinds of question an assessment can contain.
 */
enum QuestionType: string
{
    case MultipleChoice = 'multiple_choice';
    case ShortAnswer = 'short_answer';
    case FileUpload = 'file_upload';

    /**
     * Human readable label for the admin question builder.
     */
    public function label(): string
    {
        return match ($this) {
            self::MultipleChoice => 'Multiple choice',
            self::ShortAnswer => 'Short answer',
            self::FileUpload => 'File upload',
        };
    }

    /**
     * Whether the question stores a list of selectable options.
     */
    public function hasOptions(): bool
    {
        return $this === self::MultipleChoice;
    }

    /**
     * Whether the question stores file constraints (size + accepted types).
     */
    public function acceptsFile(): bool
    {
        return $this === self::FileUpload;
    }

    /**
     * The raw enum values, useful for validation rules.
     *
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
