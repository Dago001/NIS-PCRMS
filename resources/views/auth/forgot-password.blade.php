@extends('layouts.guest')

@section('title', 'Reset Password Request')

@section('content')
    <h1 class="h5 fw-bold mb-1">Password Reset Request</h1>
    <p class="small mb-3" style="color:var(--nis-text-secondary);">Enter your official NIS email address to issue an expiring reset token.</p>

    @if($errors->any())
        <x-alert type="danger">{{ $errors->first() }}</x-alert>
    @endif

    <form method="POST" action="{{ route('password.email') }}">
        @csrf
        <div class="mb-3">
            <label for="email" class="form-label">Official Email Address</label>
            <input type="email" id="email" name="email" value="{{ old('email') }}" class="form-control" required autofocus>
        </div>

        <button type="submit" class="btn-nis-primary w-100">Request Expiring Reset Token</button>
        <div class="text-center mt-3">
            <a href="{{ route('login') }}" class="small text-decoration-none" style="color:var(--nis-green);">Back to Officer Sign In</a>
        </div>
    </form>
@endsection
