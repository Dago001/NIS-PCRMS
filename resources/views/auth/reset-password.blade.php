@extends('layouts.guest')

@section('title', 'Complete Password Reset')

@section('content')
    <h1 class="h5 fw-bold mb-1">Set New Officer Password</h1>
    <p class="small mb-3" style="color:var(--nis-text-secondary);">Password must be at least 12 characters with upper, lower, numeric, and special characters.</p>

    @if($errors->any())
        <x-alert type="danger">{{ $errors->first() }}</x-alert>
    @endif

    <form method="POST" action="{{ route('password.update') }}">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <div class="mb-3">
            <label for="email" class="form-label">Official Email Address</label>
            <input type="email" id="email" name="email" value="{{ old('email', $email) }}" class="form-control" required>
        </div>
        <div class="mb-3">
            <label for="password" class="form-label">New Password</label>
            <input type="password" id="password" name="password" class="form-control" required autocomplete="new-password">
        </div>
        <div class="mb-3">
            <label for="password_confirmation" class="form-label">Confirm New Password</label>
            <input type="password" id="password_confirmation" name="password_confirmation" class="form-control" required autocomplete="new-password">
        </div>

        <button type="submit" class="btn-nis-primary w-100">Reset Password</button>
    </form>
@endsection
