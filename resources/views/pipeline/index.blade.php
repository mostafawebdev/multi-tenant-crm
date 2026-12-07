@extends('layouts.app')

@section('title', 'Pipeline')

@section('content')
    <div class="spread" style="margin-bottom: 16px;">
        <div>
            <h1 style="margin-bottom: 2px;">Pipeline</h1>
            <div class="muted small">
                {{ $leads->flatten()->count() }} leads · EGP {{ number_format($totalValue / 100, 0) }} in play
            </div>
        </div>
        <a class="btn" href="{{ route('leads.create') }}">New lead</a>
    </div>

    <form method="get" action="{{ route('pipeline.index') }}" class="card">
        <div class="filters">
            <div>
                <label for="q">Search</label>
                <input type="text" name="q" id="q" value="{{ $filters['q'] ?? '' }}" placeholder="Name, company or email">
            </div>
            <div>
                <label for="owner">Owner</label>
                <select name="owner" id="owner">
                    <option value="">Everyone</option>
                    @foreach ($owners as $owner)
                        <option value="{{ $owner->id }}" @selected((string) ($filters['owner'] ?? '') === (string) $owner->id)>
                            {{ $owner->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <button class="btn btn-quiet" type="submit">Filter</button>
            </div>
        </div>
    </form>

    <div class="board">
        @foreach ($stages as $stage)
            @php $stageLeads = $leads->get($stage->id, collect()); @endphp
            <section class="column {{ $stage->kind }}">
                <header>
                    <div>
                        <div class="name">{{ $stage->name }}</div>
                        <div class="value">EGP {{ number_format($stageLeads->sum('value_cents') / 100, 0) }}</div>
                    </div>
                    <div class="count">{{ $stageLeads->count() }}</div>
                </header>

                @foreach ($stageLeads as $lead)
                    <a class="lead-card" href="{{ route('leads.show', $lead) }}">
                        <div class="name">{{ $lead->name }}</div>
                        <div class="company">{{ $lead->company ?: 'No company' }}</div>
                        <div class="meta">
                            <span>{{ $lead->value() }}</span>
                            <span>
                                @if ($lead->owner)
                                    <span class="avatar">{{ $lead->owner->initials() }}</span>
                                @endif
                                {{ $lead->last_activity_at?->diffForHumans(short: true) ?? 'no activity' }}
                            </span>
                        </div>
                    </a>
                @endforeach

                @if ($stageLeads->isEmpty())
                    <div class="muted small" style="padding: 8px 2px;">Nothing here.</div>
                @endif
            </section>
        @endforeach
    </div>
@endsection
