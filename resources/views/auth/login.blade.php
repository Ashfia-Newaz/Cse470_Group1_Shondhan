@extends('layouts.app')

@section('title', 'Log in')

@section('content')
    <div class="page-head" style="max-width: 520px; margin: 0 auto 22px;">
        <h1>Log in</h1>
        <p class="subtitle">Welcome back to Shondhan.</p>
    </div>

    <section class="card card-narrow">
        <form method="POST" action="{{ route('login') }}" class="form" style="margin-top: 0;">
            @csrf
            <label>Email
                <input type="email" name="email" value="{{ old('email') }}" required autofocus>
            </label>
            <label>Password
                <input type="password" name="password" required>
            </label>
            <label class="check"><input type="checkbox" name="remember"> Remember me</label>
            <button class="btn">Log in</button>
        </form>
        <p class="muted" style="margin-top: 14px;">No account? <a href="{{ route('register') }}">Sign up</a></p>
    </section>
@endsection
