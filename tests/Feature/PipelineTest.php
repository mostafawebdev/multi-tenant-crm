<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\Lead;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesWorkspaces;
use Tests\TestCase;

class PipelineTest extends TestCase
{
    use CreatesWorkspaces, RefreshDatabase;

    public function test_the_board_groups_leads_by_stage(): void
    {
        $alpha = $this->workspace('Alpha Co');
        Lead::withoutTenantScope()->create([
            'tenant_id' => $alpha['tenant']->id,
            'pipeline_stage_id' => $alpha['stages']['Qualified']->id,
            'name' => 'Qualified lead',
            'value_cents' => 500000,
        ]);

        $response = $this->actingAs($alpha['user'])->get(route('pipeline.index'));

        $response->assertOk();
        $response->assertSeeInOrder(['New', 'Qualified', 'Proposal', 'Won', 'Lost']);
        $response->assertSee('Qualified lead');
        $response->assertSee('EGP 5,000');
    }

    public function test_moving_a_lead_writes_a_stage_change_activity(): void
    {
        $alpha = $this->workspace('Alpha Co');
        $lead = Lead::withoutTenantScope()->create([
            'tenant_id' => $alpha['tenant']->id,
            'pipeline_stage_id' => $alpha['stages']['New']->id,
            'name' => 'Move me',
        ]);

        $this->actingAs($alpha['user'])
            ->post(route('leads.stage', $lead), ['pipeline_stage_id' => $alpha['stages']['Proposal']->id])
            ->assertRedirect(route('leads.show', $lead));

        $this->assertSame($alpha['stages']['Proposal']->id, $lead->fresh()->pipeline_stage_id);

        $activity = Activity::where('type', 'stage_change')->firstOrFail();
        $this->assertSame('Moved from New to Proposal.', $activity->body);
        $this->assertSame($alpha['user']->id, $activity->user_id);
    }

    public function test_moving_to_the_same_stage_writes_nothing(): void
    {
        $alpha = $this->workspace('Alpha Co');
        $lead = Lead::withoutTenantScope()->create([
            'tenant_id' => $alpha['tenant']->id,
            'pipeline_stage_id' => $alpha['stages']['New']->id,
            'name' => 'Stay put',
        ]);

        $this->actingAs($alpha['user'])
            ->post(route('leads.stage', $lead), ['pipeline_stage_id' => $alpha['stages']['New']->id]);

        $this->assertSame(0, Activity::count());
    }

    public function test_logging_an_activity_updates_the_lead_timestamp(): void
    {
        $alpha = $this->workspace('Alpha Co');
        $lead = Lead::withoutTenantScope()->create([
            'tenant_id' => $alpha['tenant']->id,
            'pipeline_stage_id' => $alpha['stages']['New']->id,
            'name' => 'Call me',
            'last_activity_at' => now()->subWeek(),
        ]);

        $this->actingAs($alpha['user'])
            ->post(route('leads.activities.store', $lead), ['type' => 'call', 'body' => 'Talked budget.'])
            ->assertRedirect(route('leads.show', $lead));

        $this->assertSame(1, $lead->activities()->count());
        $this->assertTrue($lead->fresh()->last_activity_at->isToday());
    }

    public function test_an_activity_needs_a_body(): void
    {
        $alpha = $this->workspace('Alpha Co');
        $lead = Lead::withoutTenantScope()->create([
            'tenant_id' => $alpha['tenant']->id,
            'pipeline_stage_id' => $alpha['stages']['New']->id,
            'name' => 'Empty note',
        ]);

        $this->actingAs($alpha['user'])
            ->post(route('leads.activities.store', $lead), ['type' => 'note', 'body' => ''])
            ->assertSessionHasErrors('body');
    }
}
