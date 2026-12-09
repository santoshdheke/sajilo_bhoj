<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Bearer tokens for staff using the mobile app (POST /api/staff/login). Only a SHA-256 hash is stored. */
return new class extends Migration
{
    protected $connection = 'restaurant';

    public function up(): void
    {
        Schema::create('staff_api_tokens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('name')->nullable();          // device name
            $table->char('token', 64)->unique();         // sha256 of the plain token
            $table->timestamp('last_used_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('staff_api_tokens');
    }
};
