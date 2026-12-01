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
        foreach (['instagram_automations', 'twitter_automations'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->string('match_mode', 20)->default('contains');
                $table->unsignedInteger('priority')->default(0);
                $table->unsignedSmallInteger('cooldown_minutes')->default(0);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach (['instagram_automations', 'twitter_automations'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->dropColumn(['match_mode', 'priority', 'cooldown_minutes']);
            });
        }
    }
};
