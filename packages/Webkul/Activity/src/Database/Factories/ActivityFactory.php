<?php

namespace Webkul\Activity\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Webkul\Activity\Models\Activity;
use Webkul\Tenant\Models\Tenant;

class ActivityFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = Activity::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        return [
            'title'     => $this->faker->sentence,
            'type'      => 'call',
            'comment'   => $this->faker->paragraph,
            'tenant_id' => Tenant::factory(),
            'status'    => 'done',
            'is_done'   => 1,
        ];
    }
}
