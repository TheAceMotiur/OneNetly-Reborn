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
        Schema::create('whatsapp_ai_agents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('profile_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('name', 60)->default('Assistant');
            $table->string('tone', 20)->default('friendly');
            $table->text('persona')->nullable();
            $table->text('instructions')->nullable();
            $table->boolean('knowledge_enabled')->default(true);
            $table->boolean('auto_reply')->default(true);
            $table->string('handoff_keywords', 200)->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('whatsapp_ai_agents');
    }
};
