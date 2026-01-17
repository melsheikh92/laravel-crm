<?php

namespace Webkul\Tenant\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Webkul\Tenant\Models\SubscriptionPlan;

class SubscriptionPlanFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = SubscriptionPlan::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        return [
            'name'              => $this->faker->words(2, true),
            'code'              => $this->faker->unique()->slug(2),
            'description'       => $this->faker->sentence(),
            'price'             => $this->faker->randomFloat(2, 9, 99),
            'currency'          => 'USD',
            'billing_interval'  => $this->faker->randomElement(['monthly', 'quarterly', 'yearly']),
            'trial_days'        => $this->faker->numberBetween(0, 30),
            'max_users'         => $this->faker->numberBetween(1, 100),
            'max_contacts'      => $this->faker->numberBetween(100, 10000),
            'max_leads'         => $this->faker->numberBetween(100, 10000),
            'max_storage_mb'    => $this->faker->numberBetween(1024, 102400),
            'features'          => $this->faker->randomElements([
                'leads', 'contacts', 'activities', 'email', 'reports',
            ], $this->faker->numberBetween(2, 5)),
            'is_active'         => true,
            'sort_order'        => 0,
        ];
    }

    /**
     * Indicate that the plan is inactive.
     *
     * @return \Illuminate\Database\Eloquent\Factories\Factory
     */
    public function inactive()
    {
        return $this->state(function (array $attributes) {
            return [
                'is_active' => false,
            ];
        });
    }

    /**
     * Indicate that the plan has unlimited resources.
     *
     * @return \Illuminate\Database\Eloquent\Factories\Factory
     */
    public function unlimited()
    {
        return $this->state(function (array $attributes) {
            return [
                'max_users' => null,
                'max_contacts' => null,
                'max_leads' => null,
                'max_storage_mb' => null,
            ];
        });
    }

    /**
     * Indicate that the plan has no trial period.
     *
     * @return \Illuminate\Database\Eloquent\Factories\Factory
     */
    public function noTrial()
    {
        return $this->state(function (array $attributes) {
            return [
                'trial_days' => null,
            ];
        });
    }

    /**
     * Indicate that the plan is monthly.
     *
     * @return \Illuminate\Database\Eloquent\Factories\Factory
     */
    public function monthly()
    {
        return $this->state(function (array $attributes) {
            return [
                'billing_interval' => 'monthly',
            ];
        });
    }

    /**
     * Indicate that the plan is yearly.
     *
     * @return \Illuminate\Database\Eloquent\Factories\Factory
     */
    public function yearly()
    {
        return $this->state(function (array $attributes) {
            return [
                'billing_interval' => 'yearly',
            ];
        });
    }
}
