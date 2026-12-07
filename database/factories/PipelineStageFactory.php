<?php

namespace Database\Factories;

use App\Models\PipelineStage;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<PipelineStage> */
class PipelineStageFactory extends Factory
{
    protected $model = PipelineStage::class;

    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'name' => fake()->unique()->randomElement(['New', 'Qualified', 'Proposal', 'Won', 'Lost']).' '.fake()->numberBetween(1, 999),
            'position' => fake()->numberBetween(1, 5),
            'kind' => 'open',
        ];
    }
}
