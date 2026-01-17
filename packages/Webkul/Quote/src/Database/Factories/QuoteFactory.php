<?php

namespace Webkul\Quote\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Webkul\Quote\Models\Quote;
use Webkul\Tenant\Models\Tenant;

class QuoteFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = Quote::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        return [
            'subject'          => $this->faker->sentence,
            'tenant_id'        => Tenant::factory(),
            'sub_total'        => $this->faker->randomFloat(2, 100, 10000),
            'grand_total'      => $this->faker->randomFloat(2, 100, 10000),
            'discount_amount'  => 0,
            'tax_amount'       => 0,
            'status'           => 'draft',
        ];
    }
}
