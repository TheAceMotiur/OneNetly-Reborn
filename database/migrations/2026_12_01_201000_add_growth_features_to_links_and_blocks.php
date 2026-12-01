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
        Schema::table('links', function (Blueprint $table) {
            $table->string('utm_source', 255)->nullable()->after('url');
            $table->string('utm_medium', 255)->nullable()->after('utm_source');
            $table->string('utm_campaign', 255)->nullable()->after('utm_medium');
            $table->unsignedInteger('click_limit')->nullable()->after('clicks');
            $table->boolean('is_featured')->default(false)->after('click_limit');
        });

        Schema::table('profile_blocks', function (Blueprint $table) {
            $table->timestamp('ends_at')->nullable()->after('media_url');
        });
    }

    /**
     * Reverse the migration.
     */
    public function down(): void
    {
        Schema::table('links', function (Blueprint $table) {
            $table->dropColumn(['utm_source', 'utm_medium', 'utm_campaign', 'click_limit', 'is_featured']);
        });

        Schema::table('profile_blocks', function (Blueprint $table) {
            $table->dropColumn('ends_at');
        });
    }
};
