<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add the billing month, source, recorder, and note for manual monthly payments.
     */
    public function up(): void
    {
        Schema::table('child_payments', function (Blueprint $table): void {
            $table->string('billing_month', 7)->nullable();
            $table->string('source', 20)->default('stripe');
            $table->foreignId('recorded_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('note', 500)->nullable();

            // One payment record per child per month; Stripe-only rows stay nullable.
            $table->unique(['child_id', 'billing_month']);
        });
    }

    /**
     * Remove the monthly payment fields.
     */
    public function down(): void
    {
        Schema::table('child_payments', function (Blueprint $table): void {
            $table->dropUnique(['child_id', 'billing_month']);
            $table->dropConstrainedForeignId('recorded_by_id');
            $table->dropColumn(['billing_month', 'source', 'note']);
        });
    }
};
