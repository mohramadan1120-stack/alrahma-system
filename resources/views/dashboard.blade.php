@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    <div class="row g-3">
        @foreach ($stats as $stat)
            <div class="col-sm-6 col-xl-3">
                <x-stat-card :label="$stat['label']" :value="$stat['value']" />
            </div>
        @endforeach
    </div>
@endsection
