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
        Schema::create('whatsapp_conversations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('profile_id')->constrained()->cascadeOnDelete();
            $table->string('contact_phone', 40);
            $table->string('contact_name', 80)->nullable();
            $table->string('status', 20)->default('open');
            $table->string('priority', 20)->default('normal');
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('is_archived')->default(false);
            $table->boolean('is_pinned')->default(false);
            $table->unsignedInteger('unread_count')->default(0);
            $table->timestamp('last_message_at')->nullable();
            $table->timestamp('snoozed_until')->nullable();
            $table->timestamps();

            $table->unique(['profile_id', 'contact_phone']);
            $table->index(['profile_id', 'status', 'is_archived']);
            $table->index(['profile_id', 'last_message_at']);
        });

        Schema::create('whatsapp_conversation_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('whatsapp_conversation_id')->constrained('whatsapp_conversations')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->text('body');
            $table->timestamps();

            $table->index(['whatsapp_conversation_id', 'created_at'], 'whatsapp_conversation_notes_conversation_idx');
        });

        Schema::create('whatsapp_tags', function (Blueprint $table) {
            $table->id();
            $table->foreignId('profile_id')->constrained()->cascadeOnDelete();
            $table->string('name', 40);
            $table->timestamps();

            $table->unique(['profile_id', 'name']);
        });

        Schema::create('whatsapp_conversation_tag', function (Blueprint $table) {
            $table->id();
            $table->foreignId('whatsapp_conversation_id')->constrained('whatsapp_conversations')->cascadeOnDelete();
            $table->foreignId('whatsapp_tag_id')->constrained('whatsapp_tags')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['whatsapp_conversation_id', 'whatsapp_tag_id'], 'whatsapp_conversation_tag_unique');
        });

        Schema::create('whatsapp_saved_replies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('profile_id')->constrained()->cascadeOnDelete();
            $table->string('title', 60);
            $table->text('body');
            $table->timestamps();

            $table->index('profile_id');
        });

        Schema::create('whatsapp_campaign_recipients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('whatsapp_campaign_id')->constrained('whatsapp_campaigns')->cascadeOnDelete();
            $table->string('contact_phone', 40);
            $table->string('contact_name', 80)->nullable();
            $table->string('status', 20)->default('pending');
            $table->foreignId('whatsapp_message_id')->nullable()->constrained('whatsapp_messages')->nullOnDelete();
            $table->string('error', 500)->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();

            $table->unique(['whatsapp_campaign_id', 'contact_phone'], 'whatsapp_campaign_recipient_unique');
            $table->index(['whatsapp_campaign_id', 'status']);
        });

        Schema::table('whatsapp_messages', function (Blueprint $table) {
            $table->boolean('is_starred')->default(false)->after('status');
        });

        Schema::table('whatsapp_campaigns', function (Blueprint $table) {
            $table->timestamp('scheduled_at')->nullable()->after('sent_at');
            $table->index(['status', 'scheduled_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('whatsapp_campaigns', function (Blueprint $table) {
            $table->dropIndex(['status', 'scheduled_at']);
            $table->dropColumn('scheduled_at');
        });

        Schema::table('whatsapp_messages', function (Blueprint $table) {
            $table->dropColumn('is_starred');
        });

        Schema::dropIfExists('whatsapp_campaign_recipients');
        Schema::dropIfExists('whatsapp_saved_replies');
        Schema::dropIfExists('whatsapp_conversation_tag');
        Schema::dropIfExists('whatsapp_tags');
        Schema::dropIfExists('whatsapp_conversation_notes');
        Schema::dropIfExists('whatsapp_conversations');
    }
};
