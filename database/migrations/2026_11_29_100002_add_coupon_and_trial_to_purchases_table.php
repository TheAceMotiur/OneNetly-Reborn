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
            $table->foreignId('coupon_id')->nullable()->after('plan_id')
                ->constrained('plan_coupons')->nullOnDelete();
            $table->decimal('list_amount', 10, 2)->nullable()->after('amount');
            $table->decimal('discount_amount', 10, 2)->default(0)->after('list_amount');
            $table->string('billing_cycle', 10)->default('monthly')->after('discount_amount');
            $table->boolean('is_trial')->default(false)->after('billing_cycle');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('purchases', function (Blueprint $table) {
            $table->dropConstrainedForeignId('coupon_id');
            $table->dropColumn(['list_amount', 'discount_amount', 'billing_cycle', 'is_trial']);
        });
    }
};
