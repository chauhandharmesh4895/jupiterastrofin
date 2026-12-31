@extends('admin.layouts.guest')

@section('title', 'Admin Login')
@section('heading', 'Admin Login. Enter your email or username and password to continue.')

@section('content')
    <form method="POST" action="{{ route('admin.login.store') }}">
        @csrf

        <div class="mb-3">
            <label for="email" class="form-label">Email or Username</label>
            <input type="text" id="email" name="email" value="{{ old('email', old('login')) }}" class="form-control @error('email') is-invalid @enderror" placeholder="Enter Email or Username" autocomplete="username" required autofocus>
            @error('email')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-3">
            <label for="password" class="form-label">Password</label>
            <input type="password" id="password" name="password" class="form-control @error('password') is-invalid @enderror" placeholder="Enter Password" autocomplete="current-password" required>
            @error('password')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="d-flex justify-content-between align-items-center mb-3">
            <div class="form-check">
                <input type="checkbox" id="remember" name="remember" value="1" class="form-check-input">
                <label for="remember" class="form-check-label">Remember me</label>
            </div>
            <a href="{{ route('admin.password.request') }}">Forgot password?</a>
        </div>

        <div class="d-grid">
            <button type="submit" class="btn btn-primary fw-semibold py-2">Login</button>
        </div>
    </form>
@endsection
