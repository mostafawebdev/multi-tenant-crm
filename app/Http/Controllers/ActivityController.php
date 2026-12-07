<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Lead;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ActivityController extends Controller
{
    public function store(Request $request, Lead $lead): RedirectResponse
    {
        $data = $request->validate([
            'type' => ['required', 'in:note,call,email,meeting'],
            'body' => ['required', 'string', 'max:2000'],
        ]);

        Activity::create([
            'lead_id' => $lead->id,
            'user_id' => $request->user()->id,
            'type' => $data['type'],
            'body' => $data['body'],
            'happened_at' => now(),
        ]);

        $lead->forceFill(['last_activity_at' => now()])->save();

        return redirect()->route('leads.show', $lead)->with('status', 'Activity logged.');
    }
}
