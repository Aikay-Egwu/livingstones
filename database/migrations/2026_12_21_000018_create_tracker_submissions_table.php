<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A parent's monthly tracker photo for a child. One submission per child per
     * month is enforced by the unique index.
     */
    public function up(): void
    {
        Schema::create('tracker_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('child_id')->constrained()->cascadeOnDelete();
            $table->foreignId('submitted_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('month', 7);
            $table->string('photo_path');
            $table->timestamp('submitted_at')->nullable();
            $table->timestamps();

            $table->unique(['child_id', 'month']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tracker_submissions');
    }
};
