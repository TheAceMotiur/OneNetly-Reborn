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
        Schema::create('sms_contacts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('profile_id')->constrained()->cascadeOnDelete();
            $table->string('phone', 40);
            $table->string('name', 80)->nullable();
            $table->json('tags')->nullable();
            $table->boolean('opted_in')->default(true);
            $table->string('source', 30)->default('manual');
            $table->timestamp('last_messaged_at')->nullable();
            $table->timestamps();

            $table->unique(['profile_id', 'phone']);
            $table->index(['profile_id', 'opted_in']);
        });

        Schema::create('sms_campaigns', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('profile_id')->constrained()->cascadeOnDelete();
            $table->string('name', 80);
            $table->text('message');
            $table->string('audience', 20)->default('all');
            $table->string('segment', 120)->nullable();
            $table->string('status', 20)->default('draft');
            $table->unsignedInteger('sent_count')->default(0);
            $table->unsignedInteger('failed_count')->default(0);
            $table->unsignedInteger('skipped_count')->default(0);
            $table->timestamp('scheduled_at')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();

            $table->index(['profile_id', 'status']);
            $table->index(['status', 'scheduled_at']);
        });

        Schema::create('sms_campaign_recipients', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('sms_campaign_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sms_message_id')->nullable()->constrained('sms_messages')->nullOnDelete();
            $table->string('recipient', 40);
            $table->string('name', 80)->nullable();
            $table->string('status', 20)->default('sent');
            $table->string('error', 500)->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();

            $table->unique(['sms_campaign_id', 'recipient']);
        });

        Schema::table('sms_messages', function (Blueprint $table): void {
            $table->string('provider', 20)->default('textbee')->after('body');
            $table->string('external_id', 120)->nullable()->after('provider');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sms_messages', function (Blueprint $table): void {
            $table->dropColumn(['provider', 'external_id']);
        });

        Schema::dropIfExists('sms_campaign_recipients');
        Schema::dropIfExists('sms_campaigns');
        Schema::dropIfExists('sms_contacts');
    }
};
