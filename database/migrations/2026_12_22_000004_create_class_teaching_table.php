<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Link teachings to the classes they are taught to. A teaching can serve
     * more than one class, so this is a many-to-many pivot.
     */
    public function up(): void
    {
        Schema::create('class_teaching', function (Blueprint $table) {
            $table->id();
            $table->foreignId('class_id')->constrained('classes')->cascadeOnDelete();
            $table->foreignId('teaching_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['class_id', 'teaching_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('class_teaching');
    }
};
