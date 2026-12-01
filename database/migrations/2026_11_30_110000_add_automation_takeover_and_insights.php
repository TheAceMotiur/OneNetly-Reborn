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
        Schema::table('automation_activities', function (Blueprint $table) {
            $table->foreignId('flow_id')->nullable()->after('profile_id')->constrained('automation_flows')->nullOnDelete();
            $table->unsignedSmallInteger('step_index')->nullable()->after('automation_key');
            $table->string('option_label', 60)->nullable()->after('step_index');
        });

        Schema::table('profiles', function (Blueprint $table) {
            $table->boolean('facebook_automations_paused')->default(false);
            $table->boolean('instagram_automations_paused')->default(false);
            $table->boolean('twitter_automations_paused')->default(false);
            $table->boolean('whatsapp_automations_paused')->default(false);
        });

        Schema::create('automation_pauses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('profile_id')->constrained()->cascadeOnDelete();
            $table->string('platform', 20);
            $table->string('contact', 120);
            $table->timestamp('paused_until')->nullable();
            $table->string('reason', 120)->nullable();
            $table->timestamps();

            $table->unique(['profile_id', 'platform', 'contact']);
            $table->index(['profile_id', 'platform', 'paused_until']);
        });

        Schema::create('contact_opt_outs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('profile_id')->constrained()->cascadeOnDelete();
            $table->string('platform', 20);
            $table->string('contact', 120);
            $table->string('reason', 255)->nullable();
            $table->timestamps();

            $table->unique(['profile_id', 'platform', 'contact']);
        });
    }

    /**
     * Reverse the migration.
     */
    public function down(): void
    {
        Schema::dropIfExists('contact_opt_outs');
        Schema::dropIfExists('automation_pauses');

        Schema::table('profiles', function (Blueprint $table) {
            $table->dropColumn([
                'facebook_automations_paused',
                'instagram_automations_paused',
                'twitter_automations_paused',
                'whatsapp_automations_paused',
            ]);
        });

        Schema::table('automation_activities', function (Blueprint $table) {
            $table->dropConstrainedForeignId('flow_id');
            $table->dropColumn(['step_index', 'option_label']);
        });
    }
};
