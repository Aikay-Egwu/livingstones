<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Questions belonging to an assessment, ordered within the builder.
     */
    public function up(): void
    {
        Schema::create('assessment_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assessment_id')->constrained()->cascadeOnDelete();
            $table->string('type');
            $table->text('prompt');
            $table->unsignedSmallInteger('points')->default(1);
            // Multiple choice shape: { "choices": [...], "correct": index }.
            $table->json('options')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            // File upload constraints.
            $table->unsignedInteger('max_file_kb')->nullable();
            $table->string('accepted_types')->nullable();
            $table->timestamps();

            $table->index(['assessment_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assessment_questions');
    }
};
