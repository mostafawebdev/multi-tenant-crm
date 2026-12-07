@extends('layouts.app')

@section('title', $lead->name)

@section('content')
    <div class="spread" style="margin-bottom: 16px;">
        <div>
            <h1 style="margin-bottom: 2px;">{{ $lead->name }}</h1>
            <div class="muted small">{{ $lead->company ?: 'No company' }} · {{ $lead->stage->name }}</div>
        </div>
        <div class="row">
            <a class="btn btn-quiet" href="{{ route('leads.edit', $lead) }}">Edit</a>
            <a class="btn btn-quiet" href="{{ route('pipeline.index') }}">Back to board</a>
        </div>
    </div>

    <div class="grid-2" style="align-items: start;">
        <div>
            <div class="card">
                <h2>Details</h2>
                <dl class="details">
                    <dt>Email</dt><dd>{{ $lead->email ?: '—' }}</dd>
                    <dt>Phone</dt><dd>{{ $lead->phone ?: '—' }}</dd>
                    <dt>Source</dt><dd>{{ $lead->source ?: '—' }}</dd>
                    <dt>Value</dt><dd>{{ $lead->value() }}</dd>
                    <dt>Owner</dt><dd>{{ $lead->owner?->name ?? 'Unassigned' }}</dd>
                    <dt>Last activity</dt><dd>{{ $lead->last_activity_at?->format('j M Y, H:i') ?? '—' }}</dd>
                </dl>
                @if ($lead->notes)
                    <p class="small" style="margin-top: 14px;">{{ $lead->notes }}</p>
                @endif
            </div>

            <div class="card">
                <h2>Move stage</h2>
                <form method="post" action="{{ route('leads.stage', $lead) }}" class="row">
                    @csrf
                    <select name="pipeline_stage_id" style="max-width: 220px;">
                        @foreach ($stages as $stage)
                            <option value="{{ $stage->id }}" @selected($stage->id === $lead->pipeline_stage_id)>{{ $stage->name }}</option>
                        @endforeach
                    </select>
                    <button class="btn" type="submit">Move</button>
                </form>
                <p class="muted small" style="margin: 10px 0 0;">A move is written to the activity log with who did it.</p>
            </div>
        </div>

        <div>
            <div class="card">
                <h2>Log something</h2>
                <form method="post" action="{{ route('leads.activities.store', $lead) }}">
                    @csrf
                    <div class="field">
                        <label for="type">Type</label>
                        <select name="type" id="type">
                            <option value="call">Call</option>
                            <option value="email">Email</option>
                            <option value="meeting">Meeting</option>
                            <option value="note">Note</option>
                        </select>
                    </div>
                    <div class="field">
                        <label for="body">What happened</label>
                        <textarea name="body" id="body" rows="2" required></textarea>
                    </div>
                    <button class="btn" type="submit">Add to log</button>
                </form>
            </div>

            <div class="card">
                <h2>Activity</h2>
                <ul class="timeline">
                    @forelse ($lead->activities as $activity)
                        <li>
                            <div class="what">
                                <span class="tag tag-{{ $activity->type }}">{{ str_replace('_', ' ', $activity->type) }}</span>
                                {{ $activity->body }}
                            </div>
                            <div class="when">
                                {{ $activity->user?->name ?? 'System' }} · {{ $activity->happened_at->format('j M Y, H:i') }}
                            </div>
                        </li>
                    @empty
                        <li class="muted small">Nothing logged yet.</li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>
@endsection
