@extends('layouts.app')

@section('title', 'Sign up')

@section('content')
    <div class="card narrow">
        <h1>Create an account</h1>
        <form method="POST" action="{{ route('register') }}" class="form">
            @csrf
            <label>Full name
                <input type="text" name="name" value="{{ old('name') }}" required autofocus>
            </label>
            <label>Email
                <input type="email" name="email" value="{{ old('email') }}" required>
            </label>
            <label>Password (at least 8 characters)
                <input type="password" name="password" required>
            </label>
            <label>Confirm password
                <input type="password" name="password_confirmation" required>
            </label>
            <button class="btn">Sign up</button>
        </form>
        <p class="muted">Already registered? <a href="{{ route('login') }}">Log in</a></p>
    </div>
@endsection
