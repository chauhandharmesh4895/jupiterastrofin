@extends('admin.layouts.guest')

@section('title', 'Forgot Password')
@section('heading', 'Enter your email and we will send a password reset link.')

@section('content')
    <form method="POST" action="{{ route('admin.password.email') }}">
        @csrf

        <div class="mb-3">
            <label for="email" class="form-label">Email</label>
            <input type="email" id="email" name="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" placeholder="Enter Email" required autofocus>
            @error('email')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="d-grid">
            <button type="submit" class="btn btn-primary fw-semibold py-2">Send reset link</button>
        </div>
        <a href="{{ route('admin.login') }}" class="btn btn-link w-100 mt-2">Back to login</a>
    </form>
@endsection
