<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add membership role and contact details used by the member portal.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default('parent')->index()->after('password');
            $table->string('phone')->nullable()->after('role');
            $table->string('whatsapp')->nullable()->after('phone');
            $table->string('location')->nullable()->after('whatsapp');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['role', 'phone', 'whatsapp', 'location']);
        });
    }
};
