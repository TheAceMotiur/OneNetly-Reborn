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
            $table->unsignedSmallInteger('reservation_min_notice_hours')->default(2)->after('reservation_reminder_hours');
            $table->unsignedSmallInteger('reservation_max_days_ahead')->default(60)->after('reservation_min_notice_hours');
            $table->unsignedSmallInteger('reservation_slot_interval_minutes')->default(30)->after('reservation_max_days_ahead');
            $table->json('reservation_blackout_dates')->nullable()->after('reservation_slot_interval_minutes');
        });

        Schema::table('reservations', function (Blueprint $table) {
            $table->string('table_number', 20)->nullable()->after('reservation_time');
        });
    }

    /**
     * Reverse the migration.
     */
    public function down(): void
    {
        Schema::table('profiles', function (Blueprint $table) {
            $table->dropColumn([
                'reservation_min_notice_hours',
                'reservation_max_days_ahead',
                'reservation_slot_interval_minutes',
                'reservation_blackout_dates',
            ]);
        });

        Schema::table('reservations', function (Blueprint $table) {
            $table->dropColumn('table_number');
        });
    }
};
