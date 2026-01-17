<?php

namespace Webkul\User\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Webkul\User\Models\User;
use Webkul\User\Models\Role;
use Webkul\Tenant\Models\Tenant;

class UserFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = User::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        return [
            'name'        => $this->faker->name,
            'email'       => $this->faker->unique()->safeEmail,
            'password'    => bcrypt('password'),
            'role_id'     => Role::factory(),
            'tenant_id'   => Tenant::factory(),
            'status'      => 1,
        ];
    }
}
