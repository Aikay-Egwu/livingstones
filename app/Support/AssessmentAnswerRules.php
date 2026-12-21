<?php

namespace App\Support;

use App\Enums\QuestionType;
use App\Models\Assessment;
use App\Models\AssessmentQuestion;

/**
 * Builds the validation rules for an assessment's answer payload.
 * Shared by the parent portal and the student area.
 */
class AssessmentAnswerRules
{
    /**
     * Per-question rules keyed by "answers.{question id}".
     *
     * @return array<string, mixed>
     */
    public static function for(Assessment $assessment): array
    {
        $rules = ['answers' => ['required', 'array']];

        foreach ($assessment->questions as $question) {
            $key = "answers.{$question->id}";
            $rules[$key] = ['required', 'array'];

            match ($question->type) {
                QuestionType::MultipleChoice => $rules["{$key}.selected_option"] = [
                    'required', 'integer', 'min:0', 'max:'.self::lastChoiceIndex($question),
                ],
                QuestionType::ShortAnswer => $rules["{$key}.answer_text"] = [
                    'required', 'string', 'max:5000',
                ],
                QuestionType::FileUpload => $rules["{$key}.file"] = self::fileRules($question),
            };
        }

        return $rules;
    }

    /**
     * The highest valid index for a multiple choice question.
     */
    private static function lastChoiceIndex(AssessmentQuestion $question): int
    {
        return max(count($question->options['choices'] ?? []) - 1, 0);
    }

    /**
     * File rules honour the question's size and type constraints.
     *
     * @return array<int, string>
     */
    private static function fileRules(AssessmentQuestion $question): array
    {
        $rules = ['required', 'file'];

        if ($question->max_file_kb !== null) {
            $rules[] = 'max:'.$question->max_file_kb;
        }

        // `mimes` sniffs the real file type, not just the extension.
        if ($question->accepted_types !== null) {
            $rules[] = 'mimes:'.$question->accepted_types;
        }

        return $rules;
    }
}
