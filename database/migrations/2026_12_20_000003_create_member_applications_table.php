<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Public membership applications submitted from the enrolment form.
     */
    public function up(): void
    {
        Schema::create('member_applications', function (Blueprint $table) {
            $table->id();
            $table->string('child_full_name');
            $table->string('age_group');
            $table->string('location');
            $table->string('submitted_by_name');
            $table->string('submitter_relationship');
            $table->string('email')->nullable();
            $table->string('parent_whatsapp');
            $table->string('child_whatsapp');
            $table->string('commitment');
            $table->text('notes')->nullable();
            $table->string('status')->default('pending')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('member_applications');
    }
};
