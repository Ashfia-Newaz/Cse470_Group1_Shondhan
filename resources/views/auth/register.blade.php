@extends('layouts.app')

@section('title', 'Sign up')

@section('content')
    <div class="page-head" style="max-width: 520px; margin: 0 auto 22px;">
        <h1>Create an account</h1>
        <p class="subtitle">Help find missing people in your area.</p>
    </div>

    <section class="card card-narrow">
        <form method="POST" action="{{ route('register') }}" class="form" style="margin-top: 0;">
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
        <p class="muted" style="margin-top: 14px;">Already registered? <a href="{{ route('login') }}">Log in</a></p>
    </section>
@endsection
