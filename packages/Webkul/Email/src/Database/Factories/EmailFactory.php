<?php

namespace Webkul\Email\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Webkul\Email\Models\Email;
use Webkul\Tenant\Models\Tenant;

class EmailFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = Email::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        return [
            'subject'   => $this->faker->sentence,
            'body'      => $this->faker->paragraphs(3, true),
            'tenant_id' => Tenant::factory(),
            'from'      => $this->faker->email,
            'to'        => $this->faker->email,
            'is_read'   => 0,
        ];
    }
}
