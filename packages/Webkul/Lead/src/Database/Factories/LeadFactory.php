<?php

namespace Webkul\Lead\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Webkul\Lead\Models\Lead;
use Webkul\Tenant\Models\Tenant;

class LeadFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = Lead::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        return [
            'title'         => $this->faker->words(3, true),
            'tenant_id'     => Tenant::factory(),
            'status'        => 'open',
            'lead_value'    => $this->faker->randomFloat(2, 100, 10000),
            'lead_pipline_id' => 1,
            'lead_stage_id'   => 1,
        ];
    }
}
