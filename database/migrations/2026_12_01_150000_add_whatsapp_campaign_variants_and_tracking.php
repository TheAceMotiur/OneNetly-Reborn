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
        Schema::create('whatsapp_campaign_variants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('whatsapp_campaign_id')->constrained('whatsapp_campaigns')->cascadeOnDelete();
            $table->string('label', 40);
            $table->text('body');
            $table->unsignedTinyInteger('weight')->default(50);
            $table->timestamps();

            $table->unique(['whatsapp_campaign_id', 'label'], 'whatsapp_campaign_variants_unique');
        });

        Schema::table('whatsapp_campaign_recipients', function (Blueprint $table) {
            $table->string('variant_label', 40)->nullable()->after('contact_name');
        });

        Schema::create('whatsapp_tracked_links', function (Blueprint $table) {
            $table->id();
            $table->foreignId('profile_id')->constrained()->cascadeOnDelete();
            $table->foreignId('whatsapp_campaign_id')->nullable()->constrained('whatsapp_campaigns')->nullOnDelete();
            $table->string('token', 40)->unique();
            $table->string('target_url', 2048);
            $table->unsignedInteger('clicks')->default(0);
            $table->timestamps();

            $table->index('profile_id');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->unsignedInteger('whatsapp_daily_limit')->default(0)->after('whatsapp_reservation_updates');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('whatsapp_daily_limit');
        });

        Schema::dropIfExists('whatsapp_tracked_links');

        Schema::table('whatsapp_campaign_recipients', function (Blueprint $table) {
            $table->dropColumn('variant_label');
        });

        Schema::dropIfExists('whatsapp_campaign_variants');
    }
};
