{{-- Public page: the customer rates a finished trip. No login; the secret link is the access. --}}
@extends('layouts.guest')

@section('title', 'Rate your trip')

@section('content')
    <div class="container">
        <div class="row justify-content-center py-5">
            <div class="col-11 col-md-8 col-lg-6">
                <div class="card shadow-sm border-0">
                    <div class="card-body p-4">
                        <h1 class="h4 text-center mb-1">{{ config('app.name') }}</h1>
                        <p class="text-center text-muted mb-4">Rate your trip</p>

                        @if (session('success'))
                            <x-alert type="success">{{ session('success') }}</x-alert>
                        @endif

                        @if ($errors->has('evaluation'))
                            <x-alert type="danger">{{ $errors->first('evaluation') }}</x-alert>
                        @endif

                        <p>
                            Hello <strong>{{ $evaluation->booking->customer->full_name }}</strong>,
                            how was your trip to <strong>{{ $evaluation->booking->trip->destination->name }}</strong>
                            ({{ $evaluation->booking->trip->start_date->format('d M Y') }})?
                        </p>

                        @if ($evaluation->isSubmitted())
                            <div class="alert alert-light border mb-0">
                                You rated this trip <strong>{{ $evaluation->rating }} / 5</strong>. Thank you!
                            </div>
                        @else
                            <form method="POST" action="{{ route('evaluations.public.submit', $evaluation->token) }}"
                                novalidate>
                                @csrf

                                <x-form.select name="rating" label="Your rating" :options="[
                                    '' => 'Choose a rating',
                                    5 => '5 - Excellent',
                                    4 => '4 - Very good',
                                    3 => '3 - Good',
                                    2 => '2 - Fair',
                                    1 => '1 - Poor',
                                ]" />
                                <x-form.textarea name="comment" label="Comments (optional)" rows="4" />

                                <button type="submit" class="btn btn-primary w-100">Send my evaluation</button>
                            </form>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
