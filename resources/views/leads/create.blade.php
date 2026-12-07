@extends('layouts.app')

@section('title', 'New lead')

@section('content')
    <h1>New lead</h1>
    <p class="muted small">Everything you create lands in {{ $tenantName }} and nowhere else.</p>

    <form method="post" action="{{ route('leads.store') }}" class="card">
        @include('leads._form', ['lead' => new \App\Models\Lead()])
    </form>
@endsection
