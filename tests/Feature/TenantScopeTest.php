<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\Lead;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesWorkspaces;
use Tests\TestCase;

/**
 * The isolation rule itself, without HTTP in the way.
 */
class TenantScopeTest extends TestCase
{
    use CreatesWorkspaces, RefreshDatabase;

    public function test_queries_only_return_the_current_tenants_rows(): void
    {
        $alpha = $this->workspace('Alpha Co');
        $beta = $this->workspace('Beta Co');

        Lead::withoutTenantScope()->create([
            'tenant_id' => $alpha['tenant']->id,
            'pipeline_stage_id' => $alpha['stages']['New']->id,
            'name' => 'Alpha lead',
        ]);
        Lead::withoutTenantScope()->create([
            'tenant_id' => $beta['tenant']->id,
            'pipeline_stage_id' => $beta['stages']['New']->id,
            'name' => 'Beta lead',
        ]);

        $context = app(TenantContext::class);

        $context->set($alpha['tenant']);
        $this->assertSame(['Alpha lead'], Lead::pluck('name')->all());

        $context->set($beta['tenant']);
        $this->assertSame(['Beta lead'], Lead::pluck('name')->all());
    }

    public function test_without_a_context_every_row_is_visible(): void
    {
        $alpha = $this->workspace('Alpha Co');
        $beta = $this->workspace('Beta Co');

        Lead::withoutTenantScope()->create([
            'tenant_id' => $alpha['tenant']->id,
            'pipeline_stage_id' => $alpha['stages']['New']->id,
            'name' => 'Alpha lead',
        ]);
        Lead::withoutTenantScope()->create([
            'tenant_id' => $beta['tenant']->id,
            'pipeline_stage_id' => $beta['stages']['New']->id,
            'name' => 'Beta lead',
        ]);

        $this->assertSame(2, Lead::count());
        $this->assertSame(2, Lead::withoutTenantScope()->count());
    }

    public function test_creating_a_row_stamps_the_current_tenant(): void
    {
        $alpha = $this->workspace('Alpha Co');
        app(TenantContext::class)->set($alpha['tenant']);

        $lead = Lead::create([
            'pipeline_stage_id' => $alpha['stages']['New']->id,
            'name' => 'Stamped lead',
        ]);

        $this->assertSame($alpha['tenant']->id, $lead->tenant_id);
    }

    public function test_the_scope_covers_activities_too(): void
    {
        $alpha = $this->workspace('Alpha Co');
        $beta = $this->workspace('Beta Co');

        $alphaLead = Lead::withoutTenantScope()->create([
            'tenant_id' => $alpha['tenant']->id,
            'pipeline_stage_id' => $alpha['stages']['New']->id,
            'name' => 'Alpha lead',
        ]);
        $betaLead = Lead::withoutTenantScope()->create([
            'tenant_id' => $beta['tenant']->id,
            'pipeline_stage_id' => $beta['stages']['New']->id,
            'name' => 'Beta lead',
        ]);

        Activity::withoutTenantScope()->create(['tenant_id' => $alpha['tenant']->id, 'lead_id' => $alphaLead->id, 'type' => 'note', 'body' => 'alpha', 'happened_at' => now()]);
        Activity::withoutTenantScope()->create(['tenant_id' => $beta['tenant']->id, 'lead_id' => $betaLead->id, 'type' => 'note', 'body' => 'beta', 'happened_at' => now()]);

        app(TenantContext::class)->set($alpha['tenant']);

        $this->assertSame(['alpha'], Activity::pluck('body')->all());
    }

    public function test_run_as_puts_the_previous_tenant_back(): void
    {
        $alpha = $this->workspace('Alpha Co');
        $beta = $this->workspace('Beta Co');
        $context = app(TenantContext::class);
        $context->set($alpha['tenant']);

        $context->runAs($beta['tenant'], fn () => $this->assertSame($beta['tenant']->id, $context->id()));

        $this->assertSame($alpha['tenant']->id, $context->id());
    }
}
