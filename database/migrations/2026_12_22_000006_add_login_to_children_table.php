<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Give a child their own login so they can read teachings, complete
     * assignments, keep notes, and tick off daily habits. Credentials are
     * created by the parent.
     */
    public function up(): void
    {
        Schema::table('children', function (Blueprint $table) {
            $table->string('username')->nullable()->unique()->after('last_name');
            $table->string('password')->nullable()->after('username');
            $table->rememberToken()->after('password');
        });
    }

    public function down(): void
    {
        Schema::table('children', function (Blueprint $table) {
            $table->dropColumn(['username', 'password', 'remember_token']);
        });
    }
};
