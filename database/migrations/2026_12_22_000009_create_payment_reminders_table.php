<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Track expired-payment reminders so each child and month is reminded once.
     */
    public function up(): void
    {
        Schema::create('payment_reminders', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('child_id')->constrained()->cascadeOnDelete();
            $table->string('billing_month', 7);
            $table->timestamp('sent_at');
            $table->timestamps();

            $table->unique(['child_id', 'billing_month']);
        });
    }

    /**
     * Drop the reminder log.
     */
    public function down(): void
    {
        Schema::dropIfExists('payment_reminders');
    }
};
