<?php

namespace Tests\Concerns;

use App\Models\PipelineStage;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Collection;

trait CreatesWorkspaces
{
    /** @return array{tenant: Tenant, user: User, stages: Collection<string, PipelineStage>} */
    protected function workspace(string $name = 'Alpha Co'): array
    {
        $tenant = Tenant::create(['name' => $name, 'slug' => strtolower(str_replace(' ', '-', $name))]);

        $user = User::factory()->create(['tenant_id' => $tenant->id, 'name' => $name.' Owner']);

        $stages = collect([
            ['New', 1, 'open'],
            ['Qualified', 2, 'open'],
            ['Proposal', 3, 'open'],
            ['Won', 4, 'won'],
            ['Lost', 5, 'lost'],
        ])->mapWithKeys(fn (array $row) => [
            $row[0] => PipelineStage::withoutTenantScope()->create([
                'tenant_id' => $tenant->id,
                'name' => $row[0],
                'position' => $row[1],
                'kind' => $row[2],
            ]),
        ]);

        return ['tenant' => $tenant, 'user' => $user, 'stages' => $stages];
    }
}
