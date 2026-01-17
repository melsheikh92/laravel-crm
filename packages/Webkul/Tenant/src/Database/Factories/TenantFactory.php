<?php

namespace Webkul\Tenant\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Webkul\Tenant\Models\Tenant;

class TenantFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = Tenant::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        $subdomain = $this->faker->unique()->regexify('[a-z0-9]{8}');

        return [
            'name'        => $this->faker->company(),
            'domain'      => null,
            'subdomain'   => $subdomain,
            'database'    => 'tenant_'.$subdomain,
            'is_active'   => true,
            'settings'    => [],
        ];
    }

    /**
     * Indicate that the tenant is inactive.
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
     * Indicate that the tenant has a custom domain.
     *
     * @return \Illuminate\Database\Eloquent\Factories\Factory
     */
    public function withDomain()
    {
        return $this->state(function (array $attributes) {
            return [
                'domain' => $this->faker->unique()->domainName(),
            ];
        });
    }

    /**
     * Indicate that the tenant has custom settings.
     *
     * @return \Illuminate\Database\Eloquent\Factories\Factory
     */
    public function withSettings(array $settings)
    {
        return $this->state(function (array $attributes) use ($settings) {
            return [
                'settings' => $settings,
            ];
        });
    }
}
