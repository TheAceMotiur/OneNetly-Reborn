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
        Schema::table('profiles', function (Blueprint $table) {
            $table->boolean('automation_lead_capture')->default(false)->after('whatsapp_automations_paused');
            $table->boolean('automation_notify_email')->default(false)->after('automation_lead_capture');
            $table->string('automation_webhook_url', 500)->nullable()->after('automation_notify_email');
        });
    }

    /**
     * Reverse the migration.
     */
    public function down(): void
    {
        Schema::table('profiles', function (Blueprint $table) {
            $table->dropColumn([
                'automation_lead_capture',
                'automation_notify_email',
                'automation_webhook_url',
            ]);
        });
    }
};
