<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('tenant_subscriptions', function (Blueprint $table) {
            // Payment failure tracking
            $table->unsignedInteger('payment_failure_count')->default(0)->after('gateway_data');

            // Grace period for failed payments
            $table->timestamp('grace_period_ends_at')->nullable()->after('payment_failure_count');

            // Index for finding subscriptions in grace period
            $table->index('grace_period_ends_at');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('tenant_subscriptions', function (Blueprint $table) {
            $table->dropIndex(['grace_period_ends_at']);
            $table->dropColumn(['payment_failure_count', 'grace_period_ends_at']);
        });
    }
};
