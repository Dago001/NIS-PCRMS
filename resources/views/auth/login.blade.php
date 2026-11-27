@extends('layouts.guest')

@section('title', 'Sign In')

@section('content')
    <h1 class="h5 fw-bold mb-1">Sign In</h1>
    <p class="small mb-4" style="color:var(--nis-text-secondary);">Enter your service number and password.</p>

    @if($errors->any())
        <x-alert type="danger">{{ $errors->first() }}</x-alert>
    @endif

    <form method="POST" action="{{ route('login.submit') }}" data-prevent-double-submit novalidate>
        @csrf
        <div class="mb-3">
            <label for="username" class="form-label">Service Number</label>
            <input
                type="text"
                id="username"
                name="username"
                value="{{ old('username') }}"
                class="form-control nis-mono @error('username') is-invalid @enderror"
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

        <div class="mb-4">
            <div class="d-flex justify-content-between align-items-center mb-1">
                <label for="password" class="form-label mb-0">Password</label>
                <a href="{{ route('password.request') }}" class="small text-decoration-none" style="color:var(--nis-green);">Forgot password?</a>
            </div>
            <div class="input-group">
                <input
                    type="password"
                    id="password"
                    name="password"
                    class="form-control @error('password') is-invalid @enderror"
                    required
                    autocomplete="current-password"
                >
                <button type="button" class="btn btn-outline-secondary nis-pwd-toggle" data-toggle-password="password" aria-label="Show or hide password">
                    <i data-lucide="eye" style="width:16px;height:16px;"></i>
                </button>
            </div>
        </div>

        <button type="submit" class="btn-nis-primary w-100">
            <span>Sign In</span>
        </button>
    </form>
@endsection
