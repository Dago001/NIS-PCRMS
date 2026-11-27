@extends('layouts.app')

@section('title', 'Resume Draft '.$passport->tracking_number)
@section('page_title', 'Resume Draft Registration')

@section('content')
    <x-page-header
        :title="'Resume Draft: '.$passport->tracking_number"
        subtitle="Complete missing operational details and finalise the passport registration."
    >
        <x-slot:actions>
            <a href="{{ route('passports.index') }}" class="btn-nis-secondary">Back to Registry</a>
        </x-slot:actions>
    </x-page-header>

    <form method="POST" action="{{ route('passports.finalize-draft', $passport) }}" enctype="multipart/form-data">
        @csrf
        @method('PUT')

        <x-panel title="Holder & Passport Details ({{ $passport->passport_number_masked }})" icon="id-card">
            <div class="row g-3">
                <div class="col-12 col-md-4">
                    <label for="surname" class="form-label">Surname <span class="text-danger">*</span></label>
                    <input type="text" id="surname" name="surname" value="{{ old('surname', $passport->holder->surname) }}" class="form-control" required>
                </div>
                <div class="col-12 col-md-4">
                    <label for="other_names" class="form-label">Other Names <span class="text-danger">*</span></label>
                    <input type="text" id="other_names" name="other_names" value="{{ old('other_names', $passport->holder->other_names) }}" class="form-control" required>
                </div>
                <div class="col-12 col-md-4">
                    <label for="nationality_country_id" class="form-label">Nationality <span class="text-danger">*</span></label>
                    <select id="nationality_country_id" name="nationality_country_id" class="form-select" required>
                        @foreach($countries as $c)
                            <option value="{{ $c->id }}" @selected((string) old('nationality_country_id', $passport->holder->nationality_country_id) === (string) $c->id)>{{ $c->nationality ?? $c->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-3">
                    <label for="sex" class="form-label">Sex</label>
                    <select id="sex" name="sex" class="form-select">
                        @foreach(['M' => 'Male', 'F' => 'Female', 'X' => 'Unspecified'] as $k => $v)
                            <option value="{{ $k }}" @selected(old('sex', $passport->holder->sex) === $k)>{{ $v }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-3">
                    <label for="date_of_birth" class="form-label">Date of Birth</label>
                    <input type="date" id="date_of_birth" name="date_of_birth" value="{{ old('date_of_birth', $passport->holder->date_of_birth?->format('Y-m-d')) }}" class="form-control">
                </div>
                <div class="col-6 col-md-3">
                    <label for="passport_condition" class="form-label">Physical Condition</label>
                    <select id="passport_condition" name="passport_condition" class="form-select">
                        @foreach(['Intact', 'Damaged', 'Mutilated', 'Altered/Forged', 'Water Damaged', 'Pages Missing', 'Expired'] as $cond)
                            <option value="{{ $cond }}" @selected(old('passport_condition', $passport->passport_condition) === $cond)>{{ $cond }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-3">
                    <label for="handover_reference" class="form-label">Handover Reference</label>
                    <input type="text" id="handover_reference" name="handover_reference" value="{{ old('handover_reference', $passport->handover_reference) }}" class="form-control nis-mono">
                </div>
            </div>
        </x-panel>

        <x-panel title="Recovery & Foreign Agency Information" icon="globe-2">
            <div class="row g-3">
                <div class="col-12 col-md-4">
                    <label for="recovery_category_id" class="form-label">Recovery Category</label>
                    <select id="recovery_category_id" name="recovery_category_id" class="form-select" required>
                        @foreach($recoveryCategories as $cat)
                            <option value="{{ $cat->id }}" @selected((string) old('recovery_category_id', $passport->recoveryRecord?->recovery_category_id) === (string) $cat->id)>{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-4">
                    <label for="recovery_country_id" class="form-label">Recovery Country</label>
                    <select id="recovery_country_id" name="recovery_country_id" class="form-select" required>
                        @foreach($countries as $c)
                            <option value="{{ $c->id }}" @selected((string) old('recovery_country_id', $passport->recoveryRecord?->recovery_country_id) === (string) $c->id)>{{ $c->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-4">
                    <label for="case_reference" class="form-label">Case Reference</label>
                    <input type="text" id="case_reference" name="case_reference" value="{{ old('case_reference', $passport->recoveryRecord?->case_reference) }}" class="form-control nis-mono">
                </div>
                <div class="col-12">
                    <label for="narrative" class="form-label">Official Narrative</label>
                    <textarea id="narrative" name="narrative" rows="3" class="form-control">{{ old('narrative', $passport->recoveryRecord?->narrative) }}</textarea>
                </div>
            </div>
        </x-panel>

        <div class="d-flex justify-content-end gap-2">
            <a href="{{ route('passports.index') }}" class="btn-nis-secondary">Cancel</a>
            <button type="submit" class="btn-nis-primary">Finalise Registration</button>
        </div>
    </form>
@endsection
