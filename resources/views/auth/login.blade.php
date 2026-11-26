@extends('layouts.guest')

@section('title', 'Sign in')

@section('content')
<x-auth-card :title="config('app.name')" subtitle="Sign in to your account">
    <form method="POST" action="{{ route('login') }}" novalidate>
        @csrf

        <x-form.input name="email" label="Email" type="email" required autofocus autocomplete="username" />
        <x-form.input name="password" label="Password" type="password" required autocomplete="current-password" />
        <x-form.checkbox name="remember" label="Remember me" />

        <button type="submit" class="btn btn-primary w-100">Sign in</button>
    </form>
</x-auth-card>
@endsection
