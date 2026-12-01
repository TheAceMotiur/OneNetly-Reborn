<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('whatsapp_conversations', function (Blueprint $table) {
            $table->string('channel', 20)->default('whatsapp')->after('profile_id');
            $table->string('contact_handle', 40)->nullable()->after('channel');

            $table->dropUnique(['profile_id', 'contact_phone']);
            $table->unique(['profile_id', 'channel', 'contact_handle'], 'whatsapp_conversation_channel_handle_unique');
            $table->index(['profile_id', 'channel']);
        });

        Schema::table('whatsapp_messages', function (Blueprint $table) {
            $table->string('channel', 20)->default('whatsapp')->after('contact_phone');
            $table->string('contact_handle', 40)->nullable()->after('channel');

            $table->index(['profile_id', 'channel']);
        });

        DB::table('whatsapp_conversations')->update(['contact_handle' => DB::raw('contact_phone')]);
        DB::table('whatsapp_messages')->update(['contact_handle' => DB::raw('contact_phone')]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('whatsapp_messages', function (Blueprint $table) {
            $table->dropIndex(['profile_id', 'channel']);
            $table->dropColumn(['channel', 'contact_handle']);
        });

        Schema::table('whatsapp_conversations', function (Blueprint $table) {
            $table->dropUnique('whatsapp_conversation_channel_handle_unique');
            $table->dropIndex(['profile_id', 'channel']);
            $table->dropColumn(['channel', 'contact_handle']);
            $table->unique(['profile_id', 'contact_phone']);
        });
    }
};
