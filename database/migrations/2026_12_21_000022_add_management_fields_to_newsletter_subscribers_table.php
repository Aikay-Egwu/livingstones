<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Extend newsletter subscribers with tags, acquisition source, and the
     * timestamp of the last campaign delivered to them.
     */
    public function up(): void
    {
        Schema::table('newsletter_subscribers', function (Blueprint $table) {
            $table->json('tags')->nullable()->after('name');
            $table->string('source')->nullable()->after('tags');
            $table->timestamp('last_sent_at')->nullable()->after('unsubscribed_at');
        });
    }

    public function down(): void
    {
        Schema::table('newsletter_subscribers', function (Blueprint $table) {
            $table->dropColumn(['tags', 'source', 'last_sent_at']);
        });
    }
};
