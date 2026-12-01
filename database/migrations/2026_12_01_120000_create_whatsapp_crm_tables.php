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
        Schema::create('whatsapp_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('profile_id')->constrained()->cascadeOnDelete();
            $table->string('name', 80);
            $table->string('category', 30)->default('marketing');
            $table->string('language', 10)->default('en_US');
            $table->string('header', 120)->nullable();
            $table->text('body');
            $table->string('footer', 120)->nullable();
            $table->json('buttons')->nullable();
            $table->string('status', 20)->default('approved');
            $table->timestamps();

            $table->unique(['profile_id', 'name', 'language'], 'whatsapp_templates_unique');
        });

        Schema::create('whatsapp_flows', function (Blueprint $table) {
            $table->id();
            $table->foreignId('profile_id')->constrained()->cascadeOnDelete();
            $table->string('name', 80);
            $table->string('trigger_keyword', 120);
            $table->text('description')->nullable();
            $table->json('steps');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['profile_id', 'is_active']);
        });

        Schema::create('whatsapp_flow_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('whatsapp_flow_id')->constrained('whatsapp_flows')->cascadeOnDelete();
            $table->foreignId('profile_id')->constrained()->cascadeOnDelete();
            $table->string('contact_phone', 40);
            $table->unsignedInteger('current_step')->default(0);
            $table->string('status', 20)->default('active');
            $table->json('context')->nullable();
            $table->string('last_error', 500)->nullable();
            $table->timestamp('next_run_at')->nullable();
            $table->timestamps();

            $table->index(['profile_id', 'status', 'next_run_at'], 'whatsapp_flow_sessions_run_index');
            $table->index(['whatsapp_flow_id', 'contact_phone'], 'whatsapp_flow_sessions_contact_index');
        });

        Schema::create('whatsapp_deals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('profile_id')->constrained()->cascadeOnDelete();
            $table->string('title', 120);
            $table->string('contact_phone', 40)->nullable();
            $table->string('contact_name', 80)->nullable();
            $table->decimal('value', 12, 2)->default(0);
            $table->string('currency', 3)->default('USD');
            $table->string('stage', 30)->default('new');
            $table->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();

            $table->index(['profile_id', 'stage']);
            $table->index(['profile_id', 'contact_phone']);
        });

        Schema::create('whatsapp_deal_tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('whatsapp_deal_id')->constrained('whatsapp_deals')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title', 120);
            $table->timestamp('due_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['whatsapp_deal_id', 'completed_at']);
        });

        Schema::create('whatsapp_api_keys', function (Blueprint $table) {
            $table->id();
            $table->foreignId('profile_id')->constrained()->cascadeOnDelete();
            $table->string('name', 60);
            $table->string('token_hash', 64)->unique();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('whatsapp_api_keys');
        Schema::dropIfExists('whatsapp_deal_tasks');
        Schema::dropIfExists('whatsapp_deals');
        Schema::dropIfExists('whatsapp_flow_sessions');
        Schema::dropIfExists('whatsapp_flows');
        Schema::dropIfExists('whatsapp_templates');
    }
};
