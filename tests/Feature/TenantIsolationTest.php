<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\Lead;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesWorkspaces;
use Tests\TestCase;

/**
 * The same rule through the HTTP surface: what another workspace can reach.
 */
class TenantIsolationTest extends TestCase
{
    use CreatesWorkspaces, RefreshDatabase;

    public function test_the_board_only_shows_your_own_leads(): void
    {
        $alpha = $this->workspace('Alpha Co');
        $beta = $this->workspace('Beta Co');
        $this->lead($alpha, 'Alpha lead');
        $this->lead($beta, 'Beta lead');

        $this->actingAs($alpha['user'])
            ->get(route('pipeline.index'))
            ->assertOk()
            ->assertSee('Alpha lead')
            ->assertDontSee('Beta lead');
    }

    public function test_another_tenants_lead_is_not_found(): void
    {
        $alpha = $this->workspace('Alpha Co');
        $beta = $this->workspace('Beta Co');
        $betaLead = $this->lead($beta, 'Beta lead');

        $this->actingAs($alpha['user'])->get(route('leads.show', $betaLead))->assertNotFound();
        $this->actingAs($alpha['user'])->get(route('leads.edit', $betaLead))->assertNotFound();
    }

    public function test_another_tenants_lead_cannot_be_updated(): void
    {
        $alpha = $this->workspace('Alpha Co');
        $beta = $this->workspace('Beta Co');
        $betaLead = $this->lead($beta, 'Beta lead');

        $this->actingAs($alpha['user'])
            ->patch(route('leads.update', $betaLead), ['name' => 'Hijacked', 'pipeline_stage_id' => $alpha['stages']['New']->id])
            ->assertNotFound();

        $this->assertSame('Beta lead', Lead::withoutTenantScope()->find($betaLead->id)->name);
    }

    public function test_another_tenants_lead_cannot_be_moved_or_logged_against(): void
    {
        $alpha = $this->workspace('Alpha Co');
        $beta = $this->workspace('Beta Co');
        $betaLead = $this->lead($beta, 'Beta lead');

        $this->actingAs($alpha['user'])
            ->post(route('leads.stage', $betaLead), ['pipeline_stage_id' => $alpha['stages']['Won']->id])
            ->assertNotFound();

        $this->actingAs($alpha['user'])
            ->post(route('leads.activities.store', $betaLead), ['type' => 'note', 'body' => 'sneaky'])
            ->assertNotFound();

        $this->assertSame(0, Activity::withoutTenantScope()->where('body', 'sneaky')->count());
    }

    public function test_a_lead_cannot_be_put_in_another_tenants_stage(): void
    {
        $alpha = $this->workspace('Alpha Co');
        $beta = $this->workspace('Beta Co');

        $this->actingAs($alpha['user'])
            ->post(route('leads.store'), [
                'name' => 'New lead',
                'pipeline_stage_id' => $beta['stages']['New']->id,
            ])
            ->assertSessionHasErrors('pipeline_stage_id');

        $this->assertSame(0, Lead::withoutTenantScope()->count());
    }

    public function test_a_lead_cannot_be_owned_by_another_tenants_user(): void
    {
        $alpha = $this->workspace('Alpha Co');
        $beta = $this->workspace('Beta Co');

        $this->actingAs($alpha['user'])
            ->post(route('leads.store'), [
                'name' => 'New lead',
                'pipeline_stage_id' => $alpha['stages']['New']->id,
                'owner_id' => $beta['user']->id,
            ])
            ->assertSessionHasErrors('owner_id');
    }

    public function test_the_owner_filter_cannot_list_another_tenants_user(): void
    {
        $alpha = $this->workspace('Alpha Co');
        $beta = $this->workspace('Beta Co');
        $this->lead($alpha, 'Alpha lead');
        $this->lead($beta, 'Beta lead', ['owner_id' => $beta['user']->id]);

        $this->actingAs($alpha['user'])
            ->get(route('pipeline.index', ['owner' => $beta['user']->id]))
            ->assertOk()
            ->assertDontSee('Beta lead');
    }

    private function lead(array $workspace, string $name, array $attributes = []): Lead
    {
        return Lead::withoutTenantScope()->create(array_merge([
            'tenant_id' => $workspace['tenant']->id,
            'pipeline_stage_id' => $workspace['stages']['New']->id,
            'name' => $name,
            'value_cents' => 100000,
        ], $attributes));
    }
}
