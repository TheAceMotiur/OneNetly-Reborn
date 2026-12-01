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
        Schema::table('email_campaigns', function (Blueprint $table) {
            $table->string('subject_b', 150)->nullable()->after('subject');
            $table->unsignedTinyInteger('ab_split')->default(50)->after('subject_b');
            $table->string('audience_source', 30)->nullable()->after('body');
            $table->timestamp('scheduled_at')->nullable()->after('status');
            $table->unsignedInteger('opens')->default(0)->after('failed_count');
            $table->unsignedInteger('clicks')->default(0)->after('opens');
            $table->unsignedInteger('unique_opens')->default(0)->after('clicks');
            $table->unsignedInteger('unique_clicks')->default(0)->after('unique_opens');

            $table->index('scheduled_at');
        });

        Schema::create('email_campaign_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('email_campaign_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subscriber_id')->constrained()->cascadeOnDelete();
            $table->string('type', 10);
            $table->string('variant', 1)->nullable();
            $table->text('url')->nullable();
            $table->timestamp('created_at')->nullable();

            $table->index(['email_campaign_id', 'type']);
            $table->index(['subscriber_id', 'type']);
        });
    }

    /**
     * Reverse the migration.
     */
    public function down(): void
    {
        Schema::dropIfExists('email_campaign_events');

        Schema::table('email_campaigns', function (Blueprint $table) {
            $table->dropIndex(['scheduled_at']);
            $table->dropColumn([
                'subject_b', 'ab_split', 'audience_source', 'scheduled_at',
                'opens', 'clicks', 'unique_opens', 'unique_clicks',
            ]);
        });
    }
};
