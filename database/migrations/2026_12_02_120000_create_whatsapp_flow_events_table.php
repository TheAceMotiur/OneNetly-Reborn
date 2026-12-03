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
        Schema::create('whatsapp_flow_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('profile_id')->constrained()->cascadeOnDelete();
            $table->foreignId('whatsapp_flow_id')->constrained('whatsapp_flows')->cascadeOnDelete();
            $table->foreignId('whatsapp_flow_session_id')->constrained('whatsapp_flow_sessions')->cascadeOnDelete();
            $table->string('node_id', 40)->nullable();
            $table->string('node_type', 30);
            $table->string('status', 20)->default('ok');
            $table->text('detail')->nullable();
            $table->json('payload')->nullable();
            $table->unsignedInteger('duration_ms')->default(0);
            $table->timestamps();

            $table->index(['whatsapp_flow_session_id', 'id']);
            $table->index(['profile_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('whatsapp_flow_events');
    }
};
