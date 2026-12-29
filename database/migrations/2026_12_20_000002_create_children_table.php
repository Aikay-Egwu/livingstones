<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Children registered under a parent account.
     */
    public function up(): void
    {
        Schema::create('children', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('first_name');
            $table->string('last_name');
            $table->string('username')->nullable()->unique();
            $table->string('password')->nullable();
            $table->rememberToken();
            $table->date('date_of_birth')->nullable();
            $table->string('age_group');
            $classId = $table->foreignId('class_id')->nullable();

            // SQLite permits forward references; other engines need the later constraint migration.
            if (Schema::getConnection()->getDriverName() === 'sqlite') {
                $classId->constrained('classes')->nullOnDelete();
            }

            $table->string('whatsapp')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('children');
    }
};
