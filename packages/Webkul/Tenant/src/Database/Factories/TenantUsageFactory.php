<?php

namespace Webkul\Tenant\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Webkul\Tenant\Models\TenantUsage;

class TenantUsageFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = TenantUsage::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        return [
            'tenant_id'         => null, // Will be set by the test
            'users_count'       => $this->faker->numberBetween(1, 10),
            'contacts_count'    => $this->faker->numberBetween(10, 500),
            'leads_count'       => $this->faker->numberBetween(10, 500),
            'activities_count'  => $this->faker->numberBetween(50, 1000),
            'storage_used_mb'   => $this->faker->numberBetween(10, 5000),
            'last_calculated_at' => $this->faker->dateTimeThisMonth(),
        ];
    }

    /**
     * Indicate that usage is at zero (fresh tenant).
     *
     * @return \Illuminate\Database\Eloquent\Factories\Factory
     */
    public function fresh()
    {
        return $this->state(function (array $attributes) {
            return [
                'users_count' => 0,
                'contacts_count' => 0,
                'leads_count' => 0,
                'activities_count' => 0,
                'storage_used_mb' => 0,
            ];
        });
    }

    /**
     * Indicate that usage is high.
     *
     * @return \Illuminate\Database\Eloquent\Factories\Factory
     */
    public function highUsage()
    {
        return $this->state(function (array $attributes) {
            return [
                'users_count' => $this->faker->numberBetween(50, 100),
                'contacts_count' => $this->faker->numberBetween(5000, 10000),
                'leads_count' => $this->faker->numberBetween(5000, 10000),
                'activities_count' => $this->faker->numberBetween(10000, 50000),
                'storage_used_mb' => $this->faker->numberBetween(50000, 100000),
            ];
        });
    }

    /**
     * Indicate that usage has not been calculated recently.
     *
     * @return \Illuminate\Database\Eloquent\Factories\Factory
     */
    public function stale()
    {
        return $this->state(function (array $attributes) {
            return [
                'last_calculated_at' => $this->faker->dateTimeBetween('-6 months', '-3 months'),
            ];
        });
    }
}
