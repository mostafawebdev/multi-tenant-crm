<?php

namespace Database\Factories;

use App\Models\Lead;
use App\Models\PipelineStage;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Lead> */
class LeadFactory extends Factory
{
    protected $model = Lead::class;

    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'pipeline_stage_id' => fn (array $attributes) => PipelineStage::factory()->create([
                'tenant_id' => $attributes['tenant_id'],
            ])->id,
            'name' => fake()->name(),
            'company' => fake()->company(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => fake()->optional()->phoneNumber(),
            'source' => fake()->randomElement(['referral', 'website', 'cold call']),
            'value_cents' => fake()->numberBetween(50, 500) * 1000,
            'last_activity_at' => now()->subDays(fake()->numberBetween(0, 9)),
        ];
    }
}
