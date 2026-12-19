<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Local mirror of each member's Stripe membership subscription.
     */
    public function up(): void
    {
        Schema::create('subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('type'); // monthly | quarterly | yearly
            $table->string('stripe_id')->unique(); // Stripe subscription id (sub_...)
            $table->string('stripe_status');
            $table->string('stripe_price')->nullable();
            $table->unsignedSmallInteger('quantity')->default(1);
            $table->timestamp('ends_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'stripe_status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscriptions');
    }
};
