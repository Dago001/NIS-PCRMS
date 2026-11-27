@extends('layouts.guest')

@section('title', 'Reset Password')

@section('content')
    <h1 class="h5 fw-bold mb-1">Forgot Password</h1>
    <p class="small mb-4" style="color:var(--nis-text-secondary);">Enter your service number to receive a password reset link.</p>

    @if($errors->any())
        <x-alert type="danger">{{ $errors->first() }}</x-alert>
    @endif

    <form method="POST" action="{{ route('password.email') }}" data-prevent-double-submit>
        @csrf
        <div class="mb-4">
            <label for="username" class="form-label">Service Number</label>
            <input
                type="text"
                id="username"
                name="username"
                value="{{ old('username') }}"
                class="form-control nis-mono"
                required
                autofocus
                inputmode="numeric"
                pattern="[0-9]{5}"
                minlength="5"
                maxlength="5"
                autocomplete="off"
                data-digits-only="5"
                placeholder="00000"
            >
        </div>

        <button type="submit" class="btn-nis-primary w-100">Send Reset Link</button>
        <div class="text-center mt-3">
            <a href="{{ route('login') }}" class="small text-decoration-none" style="color:var(--nis-green);">Back to Sign In</a>
        </div>
    </form>
@endsection
