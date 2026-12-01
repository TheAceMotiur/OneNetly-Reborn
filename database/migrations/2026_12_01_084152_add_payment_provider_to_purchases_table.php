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
        Schema::table('purchases', function (Blueprint $table) {
            $table->string('payment_provider', 20)->nullable()->after('paypal_transaction_id');
            $table->string('provider_reference', 255)->nullable()->after('payment_provider');
            $table->string('provider_subscription_id', 255)->nullable()->after('provider_reference');

            $table->index('provider_reference');
            $table->index('provider_subscription_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('purchases', function (Blueprint $table) {
            $table->dropIndex(['provider_reference']);
            $table->dropIndex(['provider_subscription_id']);
            $table->dropColumn(['payment_provider', 'provider_reference', 'provider_subscription_id']);
        });
    }
};
