<?php

namespace Database\Factories;

use App\Models\Activity;
use App\Models\Lead;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Activity> */
class ActivityFactory extends Factory
{
    protected $model = Activity::class;

    public function definition(): array
    {
        return [
            'lead_id' => Lead::factory(),
            'tenant_id' => fn (array $attributes) => Lead::withoutTenantScope()->find($attributes['lead_id'])->tenant_id,
            'user_id' => null,
            'type' => 'note',
            'body' => fake()->sentence(),
            'happened_at' => now(),
        ];
    }
}
