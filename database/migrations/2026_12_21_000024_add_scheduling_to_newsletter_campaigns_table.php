<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add scheduling, preview copy, slug, and an optional target segment to
     * campaigns so draft campaigns can be scheduled and archived publicly.
     */
    public function up(): void
    {
        Schema::table('newsletter_campaigns', function (Blueprint $table) {
            $table->string('slug')->nullable()->unique()->after('subject');
            $table->string('preview_text')->nullable()->after('slug');
            $table->foreignId('segment_id')->nullable()->after('status')->constrained('newsletter_segments')->nullOnDelete();
            $table->timestamp('scheduled_at')->nullable()->after('sent_at');
        });
    }

    public function down(): void
    {
        Schema::table('newsletter_campaigns', function (Blueprint $table) {
            $table->dropConstrainedForeignId('segment_id');
            $table->dropColumn(['slug', 'preview_text', 'scheduled_at']);
        });
    }
};
