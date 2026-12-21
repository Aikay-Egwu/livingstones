<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Track who provisioned a staff/admin account and whether it is deactivated.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('invited_by_id')->nullable()->after('role')
                ->constrained('users')->nullOnDelete();
            $table->timestamp('invited_at')->nullable()->after('invited_by_id');
            $table->timestamp('deactivated_at')->nullable()->after('invited_at');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['invited_by_id']);
            $table->dropColumn(['invited_by_id', 'invited_at', 'deactivated_at']);
        });
    }
};
