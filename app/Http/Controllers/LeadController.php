<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Lead;
use App\Models\PipelineStage;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LeadController extends Controller
{
    public function create(TenantContext $context): View
    {
        return view('leads.create', $this->formData($context));
    }

    public function store(Request $request, TenantContext $context): RedirectResponse
    {
        $lead = Lead::create($this->validated($request, $context));

        Activity::create([
            'lead_id' => $lead->id,
            'user_id' => $request->user()->id,
            'type' => 'note',
            'body' => 'Lead created in '.$lead->stage->name.'.',
            'happened_at' => now(),
        ]);

        $lead->forceFill(['last_activity_at' => now()])->save();

        return redirect()->route('leads.show', $lead)->with('status', 'Lead created.');
    }

    public function show(Lead $lead): View
    {
        $lead->load(['activities.user', 'owner', 'stage']);

        return view('leads.show', [
            'lead' => $lead,
            'stages' => PipelineStage::query()->orderBy('position')->get(),
        ]);
    }

    public function edit(Lead $lead, TenantContext $context): View
    {
        return view('leads.edit', array_merge($this->formData($context), ['lead' => $lead]));
    }

    public function update(Request $request, Lead $lead, TenantContext $context): RedirectResponse
    {
        $lead->update($this->validated($request, $context));

        return redirect()->route('leads.show', $lead)->with('status', 'Lead updated.');
    }

    public function moveStage(Request $request, Lead $lead, TenantContext $context): RedirectResponse
    {
        $data = $request->validate([
            'pipeline_stage_id' => [
                'required',
                Rule::exists('pipeline_stages', 'id')->where('tenant_id', $context->id()),
            ],
        ]);

        $from = $lead->stage->name;
        $lead->update(['pipeline_stage_id' => $data['pipeline_stage_id']]);
        $to = $lead->fresh()->stage->name;

        if ($from !== $to) {
            Activity::create([
                'lead_id' => $lead->id,
                'user_id' => $request->user()->id,
                'type' => 'stage_change',
                'body' => "Moved from {$from} to {$to}.",
                'happened_at' => now(),
            ]);

            $lead->forceFill(['last_activity_at' => now()])->save();
        }

        return redirect()->route('leads.show', $lead)->with('status', "Moved to {$to}.");
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, TenantContext $context): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'company' => ['nullable', 'string', 'max:120'],
            'email' => ['nullable', 'email', 'max:180'],
            'phone' => ['nullable', 'string', 'max:32'],
            'source' => ['nullable', 'string', 'max:32'],
            'value' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'pipeline_stage_id' => [
                'required',
                Rule::exists('pipeline_stages', 'id')->where('tenant_id', $context->id()),
            ],
            'owner_id' => [
                'nullable',
                Rule::exists('users', 'id')->where('tenant_id', $context->id()),
            ],
        ]) + ['value_cents' => (int) round(((float) $request->input('value', 0)) * 100)];
    }

    /** @return array<string, mixed> */
    private function formData(TenantContext $context): array
    {
        return [
            'stages' => PipelineStage::query()->orderBy('position')->get(),
            'owners' => User::query()->orderBy('name')->get(),
            'tenantName' => $context->current()?->name,
        ];
    }
}
