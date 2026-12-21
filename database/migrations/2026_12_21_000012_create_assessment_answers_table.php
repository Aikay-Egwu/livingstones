<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A single answer to a question, storing text, a choice index, or a file path.
     */
    public function up(): void
    {
        Schema::create('assessment_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assessment_submission_id')->constrained()->cascadeOnDelete();
            $table->foreignId('assessment_question_id')->constrained()->cascadeOnDelete();
            $table->text('answer_text')->nullable();
            $table->unsignedSmallInteger('selected_option')->nullable();
            $table->string('file_path')->nullable();
            $table->timestamps();

            // One answer per question within a submission.
            $table->unique(['assessment_submission_id', 'assessment_question_id'], 'assessment_answer_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assessment_answers');
    }
};
