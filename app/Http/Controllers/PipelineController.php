<?php

namespace App\Http\Controllers;

use App\Models\Lead;
use App\Models\PipelineStage;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PipelineController extends Controller
{
    public function index(Request $request): View
    {
        $stages = PipelineStage::query()->orderBy('position')->get();

        // One query for the whole board; the relation is already tenant scoped.
        $leads = Lead::query()
            ->with(['owner', 'stage'])
            ->when($request->query('owner'), fn ($query, $owner) => $query->where('owner_id', $owner))
            ->when($request->query('q'), fn ($query, $search) => $query->where(function ($inner) use ($search) {
                $inner->where('name', 'like', "%{$search}%")
                    ->orWhere('company', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            }))
            ->orderByDesc('last_activity_at')
            ->get()
            ->groupBy('pipeline_stage_id');

        return view('pipeline.index', [
            'stages' => $stages,
            'leads' => $leads,
            'owners' => User::query()->orderBy('name')->get(),
            'filters' => $request->only(['owner', 'q']),
            'totalValue' => Lead::query()->sum('value_cents'),
        ]);
    }
}
