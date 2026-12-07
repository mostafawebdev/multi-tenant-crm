@extends('layouts.app')

@section('title', 'Edit '.$lead->name)

@section('content')
    <h1>Edit {{ $lead->name }}</h1>

    <form method="post" action="{{ route('leads.update', $lead) }}" class="card">
        @include('leads._form')
    </form>
@endsection
