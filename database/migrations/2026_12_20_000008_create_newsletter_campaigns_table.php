<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Newsletters composed and dispatched by admin staff.
     */
    public function up(): void
    {
        Schema::create('newsletter_campaigns', function (Blueprint $table) {
            $table->id();
            $table->string('subject');
            $table->string('slug')->nullable()->unique();
            $table->string('preview_text')->nullable();
            $table->longText('body');
            $table->string('status')->default('draft')->index();
            $segmentId = $table->foreignId('segment_id')->nullable();

            if (Schema::getConnection()->getDriverName() === 'sqlite') {
                $segmentId->constrained('newsletter_segments')->nullOnDelete();
            }

            $table->unsignedInteger('recipients_count')->default(0);
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('scheduled_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('newsletter_campaigns');
    }
};
