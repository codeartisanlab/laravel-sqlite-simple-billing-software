<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('site_visits', function (Blueprint $table) {
            $table->id();
            $table->timestamp('visited_at');
            $table->string('path');
            $table->string('method', 10);
            $table->string('session_id', 64)->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('ip_hash', 64)->nullable();
            $table->string('user_agent', 512)->nullable();
            $table->boolean('is_authenticated')->default(false);
            $table->timestamps();

            $table->index('visited_at');
            $table->index('session_id');
            $table->index('ip_hash');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('site_visits');
    }
};
