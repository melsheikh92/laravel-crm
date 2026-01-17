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
            $table->string('gateway_type')->nullable()->after('status');
            $table->string('gateway_subscription_id')->nullable()->after('gateway_type');
            $table->unsignedBigInteger('payment_method_id')->nullable()->after('gateway_subscription_id');
            $table->json('gateway_data')->nullable()->after('payment_method_id');

            $table->foreign('payment_method_id')->references('id')->on('payment_methods')->onDelete('set null');
            $table->index('gateway_type');
            $table->index('gateway_subscription_id');
            $table->index('payment_method_id');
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
            $table->dropForeign(['payment_method_id']);
            $table->dropIndex(['gateway_type']);
            $table->dropIndex(['gateway_subscription_id']);
            $table->dropIndex(['payment_method_id']);
            $table->dropColumn(['gateway_type', 'gateway_subscription_id', 'payment_method_id', 'gateway_data']);
        });
    }
};
