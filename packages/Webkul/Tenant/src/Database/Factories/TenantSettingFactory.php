<?php

namespace Webkul\Tenant\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Webkul\Tenant\Models\TenantSetting;

class TenantSettingFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = TenantSetting::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        $types = ['string', 'integer', 'boolean', 'json'];
        $type = $this->faker->randomElement($types);

        return [
            'tenant_id' => null, // Will be set by the test
            'key' => $this->faker->unique()->slug(2),
            'value' => $this->getValueForType($type),
            'type' => $type,
        ];
    }

    /**
     * Get a value based on the type.
     *
     * @param  string  $type
     * @return mixed
     */
    protected function getValueForType($type)
    {
        switch ($type) {
            case 'string':
                return $this->faker->word();
            case 'integer':
                return $this->faker->numberBetween(1, 100);
            case 'boolean':
                return $this->faker->boolean() ? '1' : '0';
            case 'json':
                return json_encode($this->faker->randomElements([
                    'option1', 'option2', 'option3',
                ], $this->faker->numberBetween(1, 3)));
            default:
                return $this->faker->word();
        }
    }

    /**
     * Indicate that the setting is a string type.
     *
     * @return \Illuminate\Database\Eloquent\Factories\Factory
     */
    public function stringType()
    {
        return $this->state(function (array $attributes) {
            return [
                'type' => 'string',
                'value' => $this->faker->word(),
            ];
        });
    }

    /**
     * Indicate that the setting is an integer type.
     *
     * @return \Illuminate\Database\Eloquent\Factories\Factory
     */
    public function integerType()
    {
        return $this->state(function (array $attributes) {
            return [
                'type' => 'integer',
                'value' => $this->faker->numberBetween(1, 100),
            ];
        });
    }

    /**
     * Indicate that the setting is a boolean type.
     *
     * @return \Illuminate\Database\Eloquent\Factories\Factory
     */
    public function booleanType()
    {
        return $this->state(function (array $attributes) {
            return [
                'type' => 'boolean',
                'value' => $this->faker->boolean() ? '1' : '0',
            ];
        });
    }

    /**
     * Indicate that the setting is a JSON type.
     *
     * @return \Illuminate\Database\Eloquent\Factories\Factory
     */
    public function jsonType()
    {
        return $this->state(function (array $attributes) {
            return [
                'type' => 'json',
                'value' => json_encode($this->faker->randomElements([
                    'option1', 'option2', 'option3',
                ], $this->faker->numberBetween(1, 3))),
            ];
        });
    }
}
