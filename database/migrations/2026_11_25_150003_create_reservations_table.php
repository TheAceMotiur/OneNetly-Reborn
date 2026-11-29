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
        Schema::create('reservations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('profile_id')->constrained()->cascadeOnDelete();
            $table->string('name', 80);
            $table->string('phone', 40);
            $table->string('email', 120)->nullable();
            $table->unsignedTinyInteger('party_size');
            $table->date('reservation_date');
            $table->string('reservation_time', 5);
            $table->text('notes')->nullable();
            $table->string('status', 20)->default('pending');
            $table->timestamps();

            $table->index(['profile_id', 'reservation_date']);
            $table->index(['profile_id', 'status']);
        });

        // sms_messages is created before this table, so its reservation foreign
        // key is declared here once the referenced table exists.
        Schema::table('sms_messages', function (Blueprint $table) {
            $table->foreign('reservation_id')->references('id')->on('reservations')->nullOnDelete();
        });
    }

    /**
     * Reverse the migration.
     */
    public function down(): void
    {
        Schema::table('sms_messages', function (Blueprint $table) {
            $table->dropForeign(['reservation_id']);
        });

        Schema::dropIfExists('reservations');
    }
};
