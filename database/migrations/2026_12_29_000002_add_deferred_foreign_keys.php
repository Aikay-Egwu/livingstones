<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasForeignKey('children', ['class_id'])) {
            Schema::table('children', function (Blueprint $table): void {
                $table->foreign('class_id')->references('id')->on('classes')->nullOnDelete();
            });
        }

        if (! Schema::hasForeignKey('newsletter_campaigns', ['segment_id'])) {
            Schema::table('newsletter_campaigns', function (Blueprint $table): void {
                $table->foreign('segment_id')->references('id')->on('newsletter_segments')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        // SQLite defines these constraints in the original create migrations.
        if (Schema::getConnection()->getDriverName() === 'sqlite') {
            return;
        }

        if (Schema::hasForeignKey('children', ['class_id'])) {
            Schema::table('children', function (Blueprint $table): void {
                $table->dropForeign(['class_id']);
            });
        }

        if (Schema::hasForeignKey('newsletter_campaigns', ['segment_id'])) {
            Schema::table('newsletter_campaigns', function (Blueprint $table): void {
                $table->dropForeign(['segment_id']);
            });
        }
    }
};
