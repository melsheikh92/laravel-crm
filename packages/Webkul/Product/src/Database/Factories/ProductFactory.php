<?php

namespace Webkul\Product\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Webkul\Product\Models\Product;
use Webkul\Tenant\Models\Tenant;

class ProductFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = Product::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        return [
            'name'      => $this->faker->words(3, true),
            'tenant_id' => Tenant::factory(),
            'sku'       => $this->faker->unique()->word,
            'price'     => $this->faker->randomFloat(2, 10, 1000),
            'quantity'  => $this->faker->numberBetween(0, 100),
        ];
    }
}
