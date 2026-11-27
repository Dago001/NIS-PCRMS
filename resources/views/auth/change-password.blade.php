@extends('layouts.app')

@section('title', 'Change Password')
@section('page_title', 'Change Password')

@section('content')
    <x-page-header title="Change Officer Password" subtitle="Updating your password automatically invalidates all other active sessions." />

    <div class="row">
        <div class="col-12 col-lg-6">
            <x-panel title="Password Policy & Update" icon="key-round">
                <p class="small mb-3" style="color:var(--nis-text-secondary);">
                    Minimum <strong>{{ config('nis.security.password_min_length', 12) }} characters</strong>, combining uppercase letters, lowercase letters, digits, and special symbols.
                </p>

                <form method="POST" action="{{ route('password.change.update') }}" data-prevent-double-submit>
                    @csrf
                    <div class="mb-3">
                        <label for="current_password" class="form-label">Current Password</label>
                        <input type="password" id="current_password" name="current_password" class="form-control" required autocomplete="current-password">
                    </div>
                    <div class="mb-3">
                        <label for="password" class="form-label">New Strong Password</label>
                        <input type="password" id="password" name="password" class="form-control" required autocomplete="new-password">
                    </div>
                    <div class="mb-3">
                        <label for="password_confirmation" class="form-label">Confirm New Password</label>
                        <input type="password" id="password_confirmation" name="password_confirmation" class="form-control" required autocomplete="new-password">
                    </div>
                    <button type="submit" class="btn-nis-primary">
                        <i data-lucide="save" style="width:16px;height:16px;"></i>
                        <span>Update Password</span>
                    </button>
                </form>
            </x-panel>
        </div>
    </div>
@endsection
