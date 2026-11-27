@extends('layouts.app')

@section('title', 'System Settings')
@section('page_title', 'System Settings & Governance')

@section('content')
    <x-page-header
        title="System Settings & Security Policies"
        subtitle="Configure lockout thresholds, separation of duties, approval levels, notification channels, and recovery objectives."
    />

    <form method="POST" action="{{ route('settings.update') }}">
        @csrf
        @method('PUT')

        @foreach($groupedSettings as $group => $items)
            <x-panel :title="ucfirst($group).' Policies'" icon="settings">
                <div class="row g-3">
                    @foreach($items as $setting)
                        <div class="col-12 col-md-6">
                            <label class="form-label fw-semibold">{{ $setting->label }}</label>
                            @if($setting->type === 'boolean')
                                <div class="form-check form-switch mt-1">
                                    <input class="form-check-input" type="checkbox" id="setting_{{ $setting->key }}" name="settings[{{ $setting->key }}]" value="1" @checked(filter_var($setting->value, FILTER_VALIDATE_BOOLEAN))>
                                    <label class="form-check-label small" for="setting_{{ $setting->key }}">{{ $setting->description }}</label>
                                </div>
                            @else
                                @if($setting->type === 'integer')
                                    <input type="number" name="settings[{{ $setting->key }}]" value="{{ old('settings.'.$setting->key, $setting->value) }}" class="form-control" step="1" min="0" inputmode="numeric" data-integer-only required>
                                @else
                                    <input type="text" name="settings[{{ $setting->key }}]" value="{{ old('settings.'.$setting->key, $setting->value) }}" class="form-control">
                                @endif
                                <div class="form-text">{{ $setting->description }}</div>
                            @endif
                        </div>
                    @endforeach
                </div>
            </x-panel>
        @endforeach

        <div class="d-flex justify-content-end">
            <button type="submit" class="btn-nis-primary">
                <i data-lucide="save" style="width:15px;height:15px;"></i>
                <span>Save System Settings</span>
            </button>
        </div>
    </form>
@endsection
