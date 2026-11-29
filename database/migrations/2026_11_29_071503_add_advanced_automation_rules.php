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
        Schema::table('whatsapp_automations', function (Blueprint $table): void {
            $table->string('match_mode', 20)->default('contains');
            $table->unsignedInteger('priority')->default(0);
            $table->unsignedSmallInteger('cooldown_minutes')->default(0);
        });

        Schema::table('profiles', function (Blueprint $table): void {
            $table->boolean('automation_quiet_hours_enabled')->default(false);
            $table->string('automation_quiet_start', 5)->default('22:00');
            $table->string('automation_quiet_end', 5)->default('08:00');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('whatsapp_automations', function (Blueprint $table): void {
            $table->dropColumn(['match_mode', 'priority', 'cooldown_minutes']);
        });

        Schema::table('profiles', function (Blueprint $table): void {
            $table->dropColumn([
                'automation_quiet_hours_enabled',
                'automation_quiet_start',
                'automation_quiet_end',
            ]);
        });
    }
};
