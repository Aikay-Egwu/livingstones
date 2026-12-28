<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('classes', function (Blueprint $table): void {
            $table->decimal('fees', 8, 2)->default(0);
        });

        foreach (['5-8' => '6.99', '9-12' => '7.99', '13-16' => '8.99'] as $range => $fee) {
            [$min, $max] = explode('-', $range);

            DB::table('classes')->where('min_age', $min)->where('max_age', $max)->update(['fees' => $fee]);
        }
    }

    public function down(): void
    {
        Schema::table('classes', function (Blueprint $table): void {
            $table->dropColumn('fees');
        });
    }
};
