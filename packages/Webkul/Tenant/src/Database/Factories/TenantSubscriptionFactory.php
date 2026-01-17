<?php

namespace Webkul\Tenant\Database\Factories;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\Factory;
use Webkul\Tenant\Models\TenantSubscription;

class TenantSubscriptionFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = TenantSubscription::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        return [
            'tenant_id'             => null, // Will be set by the test
            'plan_id'               => null, // Will be set by the test
            'starts_at'             => Carbon::now(),
            'ends_at'               => Carbon::now()->addMonth(),
            'trial_ends_at'         => null,
            'status'                => 'active',
            'gateway_type'          => null,
            'gateway_subscription_id' => null,
            'payment_method_id'     => null,
            'gateway_data'          => [],
            'payment_failure_count' => 0,
            'grace_period_ends_at'  => null,
        ];
    }

    /**
     * Indicate that the subscription is on trial.
     *
     * @return \Illuminate\Database\Eloquent\Factories\Factory
     */
    public function trial()
    {
        return $this->state(function (array $attributes) {
            return [
                'status' => 'trial',
                'trial_ends_at' => Carbon::now()->addDays(14),
            ];
        });
    }

    /**
     * Indicate that the subscription is cancelled.
     *
     * @return \Illuminate\Database\Eloquent\Factories\Factory
     */
    public function cancelled()
    {
        return $this->state(function (array $attributes) {
            return [
                'status' => 'cancelled',
            ];
        });
    }

    /**
     * Indicate that the subscription is expired.
     *
     * @return \Illuminate\Database\Eloquent\Factories\Factory
     */
    public function expired()
    {
        return $this->state(function (array $attributes) {
            return [
                'status' => 'expired',
                'ends_at' => Carbon::now()->subDay(),
            ];
        });
    }

    /**
     * Indicate that the subscription is past due.
     *
     * @return \Illuminate\Database\Eloquent\Factories\Factory
     */
    public function pastDue()
    {
        return $this->state(function (array $attributes) {
            return [
                'status' => 'past_due',
                'grace_period_ends_at' => Carbon::now()->addDays(7),
                'payment_failure_count' => 1,
            ];
        });
    }

    /**
     * Indicate that the subscription has no end date (auto-renewing).
     *
     * @return \Illuminate\Database\Eloquent\Factories\Factory
     */
    public function autoRenewing()
    {
        return $this->state(function (array $attributes) {
            return [
                'ends_at' => null,
            ];
        });
    }

    /**
     * Indicate that the subscription has gateway data.
     *
     * @return \Illuminate\Database\Eloquent\Factories\Factory
     */
    public function withGateway(string $gatewayType, array $gatewayData = [])
    {
        return $this->state(function (array $attributes) use ($gatewayType, $gatewayData) {
            return [
                'gateway_type' => $gatewayType,
                'gateway_data' => $gatewayData,
            ];
        });
    }
}
