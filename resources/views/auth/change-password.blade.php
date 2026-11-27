@extends('layouts.app')

@section('title', 'Change Password')
@section('page_title', 'Change Password')

@section('content')
    @php($minLen = $passwordMinLength ?? \App\Support\NisValidation::passwordMinLength())
    <x-page-header title="Change Password" subtitle="Update your account password." />

    <div class="row g-3 align-items-stretch">
        <div class="col-12 col-lg-6">
            <x-panel title="Update Password" icon="key-round" class="h-100 mb-0">
                <form method="POST" action="{{ route('password.change.update') }}" data-prevent-double-submit data-password-policy data-min-length="{{ $minLen }}">
                    @csrf
                    <div class="mb-3">
                        <label for="current_password" class="form-label">Current Password</label>
                        <div class="input-group">
                            <input type="password" id="current_password" name="current_password" class="form-control" required autocomplete="current-password">
                            <button type="button" class="btn btn-outline-secondary nis-pwd-toggle" data-toggle-password="current_password" aria-label="Toggle password visibility">
                                <i data-lucide="eye" style="width:16px;height:16px;"></i>
                            </button>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="password" class="form-label">New Password</label>
                        <div class="input-group">
                            <input type="password" id="password" name="password" class="form-control" required minlength="{{ $minLen }}" autocomplete="new-password" data-policy-input>
                            <button type="button" class="btn btn-outline-secondary nis-pwd-toggle" data-toggle-password="password" aria-label="Toggle password visibility">
                                <i data-lucide="eye" style="width:16px;height:16px;"></i>
                            </button>
                        </div>
                        <ul class="nis-pwd-checklist mt-2 mb-0" aria-live="polite">
                            <li data-check="length">At least {{ $minLen }} characters</li>
                            <li data-check="letter">One letter</li>
                            <li data-check="number">One number</li>
                            <li data-check="symbol">One special character</li>
                        </ul>
                    </div>
                    <div class="mb-4">
                        <label for="password_confirmation" class="form-label">Confirm Password</label>
                        <div class="input-group">
                            <input type="password" id="password_confirmation" name="password_confirmation" class="form-control" required minlength="{{ $minLen }}" autocomplete="new-password" data-policy-confirm>
                            <button type="button" class="btn btn-outline-secondary nis-pwd-toggle" data-toggle-password="password_confirmation" aria-label="Toggle password visibility">
                                <i data-lucide="eye" style="width:16px;height:16px;"></i>
                            </button>
                        </div>
                        <div class="nis-pwd-match small mt-1" data-policy-match></div>
                    </div>
                    <button type="submit" class="btn-nis-primary">
                        <span>Update Password</span>
                    </button>
                </form>
            </x-panel>
        </div>

        <div class="col-12 col-lg-6">
            <div class="nis-panel h-100 mb-0 overflow-hidden">
                <x-auth-showcase :compact="true" />
            </div>
        </div>
    </div>
@endsection
