<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Personal notes a student keeps while studying a teaching. One note per
     * student per teaching.
     */
    public function up(): void
    {
        Schema::create('teaching_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('child_id')->constrained()->cascadeOnDelete();
            $table->foreignId('teaching_id')->constrained()->cascadeOnDelete();
            $table->text('body');
            $table->timestamps();

            $table->unique(['child_id', 'teaching_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('teaching_notes');
    }
};
