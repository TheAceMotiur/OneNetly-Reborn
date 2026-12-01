<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migration.
     */
    public function up(): void
    {
        Schema::create('automation_flows', function (Blueprint $table) {
            $table->id();
            $table->foreignId('profile_id')->constrained()->cascadeOnDelete();
            $table->string('platform', 20);
            $table->string('name', 80);
            $table->string('trigger', 20)->default('keyword');
            $table->string('keywords', 500)->nullable();
            $table->json('steps');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['profile_id', 'platform', 'is_active']);
        });

        Schema::create('automation_flow_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('profile_id')->constrained()->cascadeOnDelete();
            $table->foreignId('flow_id')->constrained('automation_flows')->cascadeOnDelete();
            $table->string('platform', 20);
            $table->string('contact', 120);
            $table->unsignedSmallInteger('step_index')->default(0);
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();

            $table->unique(['profile_id', 'platform', 'contact']);
        });
    }

    /**
     * Reverse the migration.
     */
    public function down(): void
    {
        Schema::dropIfExists('automation_flow_sessions');
        Schema::dropIfExists('automation_flows');
    }
};
