<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Weekly classes with an age range, optional teacher, schedule, and capacity.
     */
    public function up(): void
    {
        Schema::create('classes', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->unsignedTinyInteger('min_age');
            $table->unsignedTinyInteger('max_age');
            $table->foreignId('teacher_id')->nullable()->constrained('users')->nullOnDelete();
            $table->json('schedule')->nullable();
            $table->unsignedInteger('capacity')->default(20);
            $table->decimal('fees', 8, 2)->default(0);
            $table->string('whatsapp_group', 2048)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            // Supports the active-age-range lookup used by overlap and eligibility checks.
            $table->index(['is_active', 'min_age', 'max_age']);
        });

        foreach (['5-8' => '6.99', '9-12' => '7.99', '13-16' => '8.99'] as $range => $fee) {
            [$min, $max] = explode('-', $range);

            DB::table('classes')->where('min_age', $min)->where('max_age', $max)->update(['fees' => $fee]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('classes');
    }
};
