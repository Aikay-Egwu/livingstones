<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Reshape membership applications from a per-child form into a parent-centric
     * record. Children now live in their own table, so the child columns are
     * replaced by a link to the parent account and their gender.
     */
    public function up(): void
    {
        Schema::table('member_applications', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->unique()->after('id')->constrained()->cascadeOnDelete();
            $table->string('gender')->nullable()->after('email');
        });

        Schema::table('member_applications', function (Blueprint $table) {
            $table->dropColumn([
                'child_full_name', 'age_group', 'location', 'submitted_by_name',
                'submitter_relationship', 'parent_whatsapp', 'child_whatsapp', 'commitment',
            ]);
        });
    }

    public function down(): void
    {
        Schema::table('member_applications', function (Blueprint $table) {
            $table->string('child_full_name');
            $table->string('age_group');
            $table->string('location');
            $table->string('submitted_by_name');
            $table->string('submitter_relationship');
            $table->string('parent_whatsapp');
            $table->string('child_whatsapp');
            $table->string('commitment');
        });

        Schema::table('member_applications', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
            $table->dropColumn('gender');
        });
    }
};
