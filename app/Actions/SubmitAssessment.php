<?php

namespace App\Actions;

use App\Enums\QuestionType;
use App\Enums\SubmissionStatus;
use App\Models\AcademicRecord;
use App\Models\Assessment;
use App\Models\AssessmentQuestion;
use App\Models\AssessmentSubmission;
use App\Models\Child;
use App\Models\User;
use App\Notifications\AssessmentSubmittedNotification;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Records a child's assessment submission: persists answers (storing any
 * uploads privately), writes an academic record entry, and confirms by email.
 */
class SubmitAssessment
{
    /**
     * Submit the answers for a child, guarding deadlines and duplicates.
     *
     * The submitter is the parent, or null when the student answers directly.
     *
     * @param  array<string, mixed>  $answers  Answers keyed by question id.
     */
    public function handle(Assessment $assessment, Child $child, ?User $submitter, array $answers): AssessmentSubmission
    {
        $this->guardDeadline($assessment);
        $this->guardNotSubmitted($assessment, $child);

        $questions = $assessment->questions()->get();

        $submission = DB::transaction(function () use ($assessment, $child, $submitter, $answers, $questions) {
            $submission = $assessment->submissions()->create([
                'child_id' => $child->id,
                'submitted_by_id' => $submitter?->id,
                'submitted_at' => now(),
                'status' => SubmissionStatus::Submitted,
            ]);

            foreach ($questions as $question) {
                $submission->answers()->create([
                    'assessment_question_id' => $question->id,
                    ...$this->answerAttributes($question, $answers, $submission),
                ]);
            }

            AcademicRecord::create([
                'child_id' => $child->id,
                'assessment_submission_id' => $submission->id,
                'title' => $assessment->title,
                'summary' => __(':count question(s) answered', ['count' => $questions->count()]),
                'recorded_on' => now()->toDateString(),
            ]);

            return $submission;
        });

        $child->user?->notify(new AssessmentSubmittedNotification(
            childName: $child->fullName(),
            assessmentTitle: $assessment->title,
        ));

        return $submission;
    }

    /**
     * Map a validated answer payload to the columns for its question type.
     *
     * @param  array<string, mixed>  $answers
     * @return array<string, mixed>
     */
    private function answerAttributes(AssessmentQuestion $question, array $answers, AssessmentSubmission $submission): array
    {
        /** @var string $key */
        $key = (string) $question->id;
        $payload = $answers[$key] ?? null;
        $payload = is_array($payload) ? $payload : [];

        return match ($question->type) {
            QuestionType::MultipleChoice => [
                'answer_text' => null,
                'selected_option' => (int) $payload['selected_option'],
                'file_path' => null,
            ],
            QuestionType::ShortAnswer => [
                'answer_text' => (string) $payload['answer_text'],
                'selected_option' => null,
                'file_path' => null,
            ],
            QuestionType::FileUpload => [
                'answer_text' => null,
                'selected_option' => null,
                'file_path' => $this->storeFile($payload['file'] ?? null, $submission),
            ],
        };
    }

    /**
     * Store an uploaded answer on the private disk, returning its path.
     */
    private function storeFile(mixed $file, AssessmentSubmission $submission): string
    {
        if (! $file instanceof UploadedFile) {
            throw ValidationException::withMessages([
                'answers' => __('A required file upload is missing.'),
            ]);
        }

        $path = $file->store("assessment-answers/{$submission->id}", 'local');

        if ($path === false) {
            throw ValidationException::withMessages([
                'answers' => __('The file could not be stored.'),
            ]);
        }

        return $path;
    }

    /**
     * Reject submissions made after the deadline has passed.
     */
    private function guardDeadline(Assessment $assessment): void
    {
        if ($assessment->due_at !== null && $assessment->due_at->isPast()) {
            throw ValidationException::withMessages([
                'assessment' => __('The deadline for this assessment has passed.'),
            ]);
        }
    }

    /**
     * Reject a second submission for the same child (idempotency guard).
     */
    private function guardNotSubmitted(Assessment $assessment, Child $child): void
    {
        $exists = $assessment->submissions()->where('child_id', $child->id)->exists();

        if ($exists) {
            throw ValidationException::withMessages([
                'assessment' => __(':child has already submitted this assessment.', [
                    'child' => $child->fullName(),
                ]),
            ]);
        }
    }
}
