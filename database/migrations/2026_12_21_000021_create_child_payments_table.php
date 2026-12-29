<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Per-child payments (one-time gifts and monthly commitments) mirrored from
     * Stripe so history, receipts, and reporting stay local and fast.
     */
    public function up(): void
    {
        Schema::create('child_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('child_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('amount'); // minor units (e.g. pence)
            $table->string('currency', 3)->default('gbp');
            $table->string('type'); // one_time | recurring
            $table->string('status')->default('pending');
            $table->string('stripe_payment_intent_id')->nullable()->unique();
            $table->string('stripe_subscription_id')->nullable()->index();
            $table->timestamp('paid_at')->nullable();
            $table->string('receipt_url')->nullable();
             $table->string('billing_month', 7)->nullable();
            $table->string('source', 20)->default('stripe');
            $table->foreignId('recorded_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('note', 500)->nullable();

            // One payment record per child per month; Stripe-only rows stay nullable.
            $table->timestamp('reminded_at')->nullable();
            $table->timestamps();
            
            $table->unique(['child_id', 'billing_month']);
            $table->index(['child_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('child_payments');
    }
};
