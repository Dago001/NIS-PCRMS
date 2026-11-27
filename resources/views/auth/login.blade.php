@extends('layouts.guest')

@section('title', 'Officer Sign In')

@section('content')
    <h1 class="h5 fw-bold mb-1">Officer Authentication</h1>
    <p class="small mb-3" style="color:var(--nis-text-secondary);">Sign in with your individual NIS email address or service number.</p>

    @if($errors->any())
        <x-alert type="danger">{{ $errors->first() }}</x-alert>
    @endif

    <form method="POST" action="{{ route('login.submit') }}" data-prevent-double-submit>
        @csrf
        <div class="mb-3">
            <label for="identifier" class="form-label">Official Email or Service Number</label>
            <input type="text" id="identifier" name="identifier" value="{{ old('identifier') }}" class="form-control" required autofocus autocomplete="username" placeholder="e.g. officer@immigration.gov.ng or NIS/DFU/0001">
        </div>

        <div class="mb-3">
            <div class="d-flex justify-content-between align-items-center">
                <label for="password" class="form-label mb-1">Password</label>
                <a href="{{ route('password.request') }}" class="small text-decoration-none" style="color:var(--nis-green);">Forgot password?</a>
            </div>
            <input type="password" id="password" name="password" class="form-control" required autocomplete="current-password">
        </div>

        <button type="submit" class="btn-nis-primary w-100 mt-2">
            <i data-lucide="lock" style="width:16px;height:16px;"></i>
            <span>Sign In to NIS-PCRMS</span>
        </button>
    </form>
@endsection
