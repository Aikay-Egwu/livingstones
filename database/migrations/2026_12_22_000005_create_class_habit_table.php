<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Assign habits (daily tasks) to classes. A habit can apply to several
     * classes, so this is a many-to-many pivot.
     */
    public function up(): void
    {
        Schema::create('class_habit', function (Blueprint $table) {
            $table->id();
            $table->foreignId('class_id')->constrained('classes')->cascadeOnDelete();
            $table->foreignId('habit_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['class_id', 'habit_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('class_habit');
    }
};
