<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Optional resource links (title + URL) attached to a teaching.
     */
    public function up(): void
    {
        Schema::table('teachings', function (Blueprint $table) {
            $table->json('resources')->nullable()->after('video_url');
        });
    }

    public function down(): void
    {
        Schema::table('teachings', function (Blueprint $table) {
            $table->dropColumn('resources');
        });
    }
};
