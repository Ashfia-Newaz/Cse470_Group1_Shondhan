@extends('layouts.app')

@section('title', 'Log in')

@section('content')
    <div class="card narrow">
        <h1>Log in</h1>
        <form method="POST" action="{{ route('login') }}" class="form">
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
        <p class="muted">No account? <a href="{{ route('register') }}">Sign up</a></p>
    </div>
@endsection
