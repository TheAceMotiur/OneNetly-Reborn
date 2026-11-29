<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('ai_credentials', function (Blueprint $table) {
            $table->id();
            $table->string('provider', 20);
            $table->string('label', 80)->nullable();
            $table->string('model', 120)->nullable();
            $table->text('api_key');
            $table->unsignedInteger('position')->default(0);
            $table->timestamp('frozen_until')->nullable();
            $table->string('frozen_reason', 255)->nullable();
            $table->text('last_error')->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamps();

            $table->index(['provider', 'position']);
            $table->index('frozen_until');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ai_credentials');
    }
};
