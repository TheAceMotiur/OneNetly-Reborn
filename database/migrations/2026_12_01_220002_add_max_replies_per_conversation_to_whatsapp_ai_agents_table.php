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
        Schema::table('whatsapp_ai_agents', function (Blueprint $table) {
            $table->unsignedSmallInteger('max_replies_per_conversation')->default(0)->after('handoff_keywords');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('whatsapp_ai_agents', function (Blueprint $table) {
            $table->dropColumn('max_replies_per_conversation');
        });
    }
};
