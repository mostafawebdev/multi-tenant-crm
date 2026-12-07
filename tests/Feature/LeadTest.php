<?php

namespace Tests\Feature;

use App\Models\Lead;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesWorkspaces;
use Tests\TestCase;

class LeadTest extends TestCase
{
    use CreatesWorkspaces, RefreshDatabase;

    public function test_guests_are_sent_to_the_login_page(): void
    {
        $this->get(route('pipeline.index'))->assertRedirect(route('login'));
    }

    public function test_a_lead_can_be_created_and_lands_in_the_right_workspace(): void
    {
        $alpha = $this->workspace('Alpha Co');

        $this->actingAs($alpha['user'])
            ->post(route('leads.store'), [
                'name' => 'Layla Mansour',
                'company' => 'Mansour Textiles',
                'email' => 'layla.mansour@example.com',
                'value' => '2400',
                'pipeline_stage_id' => $alpha['stages']['New']->id,
                'owner_id' => $alpha['user']->id,
            ])
            ->assertRedirect();

        $lead = Lead::firstOrFail();
        $this->assertSame('Layla Mansour', $lead->name);
        $this->assertSame(240000, $lead->value_cents);
        $this->assertSame($alpha['tenant']->id, $lead->tenant_id);
        $this->assertSame(1, $lead->activities()->count());
    }

    public function test_a_lead_can_be_edited(): void
    {
        $alpha = $this->workspace('Alpha Co');
        $lead = Lead::withoutTenantScope()->create([
            'tenant_id' => $alpha['tenant']->id,
            'pipeline_stage_id' => $alpha['stages']['New']->id,
            'name' => 'Old name',
        ]);

        $this->actingAs($alpha['user'])
            ->patch(route('leads.update', $lead), [
                'name' => 'New name',
                'company' => 'Acme',
                'pipeline_stage_id' => $alpha['stages']['Qualified']->id,
            ])
            ->assertRedirect(route('leads.show', $lead));

        $this->assertSame('New name', $lead->fresh()->name);
    }

    public function test_the_board_can_be_searched(): void
    {
        $alpha = $this->workspace('Alpha Co');
        foreach (['Layla Mansour', 'Tarek Zaki'] as $name) {
            Lead::withoutTenantScope()->create([
                'tenant_id' => $alpha['tenant']->id,
                'pipeline_stage_id' => $alpha['stages']['New']->id,
                'name' => $name,
            ]);
        }

        $this->actingAs($alpha['user'])
            ->get(route('pipeline.index', ['q' => 'Zaki']))
            ->assertOk()
            ->assertSee('Tarek Zaki')
            ->assertDontSee('Layla Mansour');
    }

    public function test_a_lead_needs_a_name_and_a_stage(): void
    {
        $alpha = $this->workspace('Alpha Co');

        $this->actingAs($alpha['user'])
            ->post(route('leads.store'), ['name' => ''])
            ->assertSessionHasErrors(['name', 'pipeline_stage_id']);
    }
}
