@extends('layouts.app')

@section('title', 'Register Passport')
@section('page_title', 'Register Passport')

@section('content')
    <x-page-header title="Register Passport">
        <x-slot:actions>
            <a href="{{ route('passports.index') }}" class="btn-nis-secondary">Back to Records</a>
        </x-slot:actions>
    </x-page-header>

    <form method="POST" action="{{ route('passports.store') }}" enctype="multipart/form-data" data-prevent-double-submit>
        @csrf

        <x-panel title="Section A - Passport & Holder Details">
            <div class="row g-3">
                <div class="col-12 col-md-4">
                    <label for="passport_number" class="form-label">Passport Number <span class="text-danger">*</span></label>
                    <input type="text" id="passport_number" name="passport_number" value="{{ old('passport_number') }}" class="form-control nis-mono" required placeholder="e.g. A09123456">
                </div>
                <div class="col-12 col-md-4">
                    <label for="passport_type_id" class="form-label">Passport Type <span class="text-danger">*</span></label>
                    <select id="passport_type_id" name="passport_type_id" class="form-select" required>
                        <option value="">Select Passport Type</option>
                        @foreach($passportTypes as $pt)
                            <option value="{{ $pt->id }}" @selected((string) old('passport_type_id') === (string) $pt->id)>{{ $pt->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-4">
                    <label for="issuing_country_id" class="form-label">Issuing Country <span class="text-danger">*</span></label>
                    <select id="issuing_country_id" name="issuing_country_id" class="form-select" required>
                        <option value="">Select Issuing Country</option>
                        @foreach($countries as $c)
                            <option value="{{ $c->id }}" @selected((string) old('issuing_country_id') === (string) $c->id)>{{ $c->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-12 col-md-4">
                    <label for="surname" class="form-label">Holder Surname <span class="text-danger">*</span></label>
                    <input type="text" id="surname" name="surname" value="{{ old('surname') }}" class="form-control" required>
                </div>
                <div class="col-12 col-md-4">
                    <label for="other_names" class="form-label">Holder Other Names <span class="text-danger">*</span></label>
                    <input type="text" id="other_names" name="other_names" value="{{ old('other_names') }}" class="form-control" required>
                </div>
                <div class="col-12 col-md-4">
                    <label for="nationality_country_id" class="form-label">Holder Nationality <span class="text-danger">*</span></label>
                    <select id="nationality_country_id" name="nationality_country_id" class="form-select" required>
                        <option value="">Select Nationality</option>
                        @foreach($countries as $c)
                            <option value="{{ $c->id }}" @selected((string) old('nationality_country_id') === (string) $c->id)>{{ $c->nationality ?? $c->name }} ({{ $c->name }})</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-6 col-md-3">
                    <label for="date_of_birth" class="form-label">Date of Birth</label>
                    <input type="date" id="date_of_birth" name="date_of_birth" value="{{ old('date_of_birth') }}" class="form-control">
                </div>
                <div class="col-6 col-md-3">
                    <label for="sex" class="form-label">Sex <span class="text-danger">*</span></label>
                    <select id="sex" name="sex" class="form-select" required>
                        <option value="M" @selected(old('sex') === 'M')>Male (M)</option>
                        <option value="F" @selected(old('sex') === 'F')>Female (F)</option>
                        <option value="X" @selected(old('sex') === 'X')>Unspecified (X)</option>
                    </select>
                </div>
                <div class="col-6 col-md-3">
                    <label for="date_of_issue" class="form-label">Date of Issue</label>
                    <input type="date" id="date_of_issue" name="date_of_issue" value="{{ old('date_of_issue') }}" class="form-control">
                </div>
                <div class="col-6 col-md-3">
                    <label for="expiry_date" class="form-label">Expiry Date</label>
                    <input type="date" id="expiry_date" name="expiry_date" value="{{ old('expiry_date') }}" class="form-control">
                </div>

                <div class="col-12 col-md-4">
                    <label for="place_of_issue" class="form-label">Place of Issue</label>
                    <input type="text" id="place_of_issue" name="place_of_issue" value="{{ old('place_of_issue') }}" class="form-control" placeholder="e.g. Abuja, Ikoyi, London">
                </div>
                <div class="col-12 col-md-4">
                    <label for="issuing_authority" class="form-label">Issuing Authority</label>
                    <input type="text" id="issuing_authority" name="issuing_authority" value="{{ old('issuing_authority') }}" class="form-control" placeholder="e.g. Nigeria Immigration Service">
                </div>
                <div class="col-12 col-md-4">
                    <label for="place_of_birth" class="form-label">Place of Birth</label>
                    <input type="text" id="place_of_birth" name="place_of_birth" value="{{ old('place_of_birth') }}" class="form-control">
                </div>
            </div>

            @can('passports.approve_duplicate_exception')
                <div class="mt-3 pt-3 border-top">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="duplicate_exception_approved" name="duplicate_exception_approved" value="1" @checked(old('duplicate_exception_approved'))>
                        <label class="form-check-label small fw-semibold" for="duplicate_exception_approved">
                            Supervisor Duplicate / Replacement Document Exception
                        </label>
                    </div>
                    <div class="mt-2">
                        <input type="text" name="duplicate_exception_reason" value="{{ old('duplicate_exception_reason') }}" class="form-control form-control-sm" placeholder="Mandatory justification if registering a genuine duplicate or replacement passport...">
                    </div>
                </div>
            @endcan
        </x-panel>

        {{-- SECTION B: Recovery and Seizure Details --}}
        <x-panel title="Section B - Recovery & Seizure Details" icon="map-pin">
            <div class="row g-3">
                <div class="col-12 col-md-4">
                    <label for="recovery_category_id" class="form-label">Recovery Classification <span class="text-danger">*</span></label>
                    <select id="recovery_category_id" name="recovery_category_id" class="form-select" required>
                        <option value="">Select Category</option>
                        @foreach($recoveryCategories as $cat)
                            <option value="{{ $cat->id }}" @selected((string) old('recovery_category_id') === (string) $cat->id)>{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-4">
                    <label for="recovery_country_id" class="form-label">Country of Recovery <span class="text-danger">*</span></label>
                    <select id="recovery_country_id" name="recovery_country_id" class="form-select" required>
                        <option value="">Select Country</option>
                        @foreach($countries as $c)
                            <option value="{{ $c->id }}" @selected((string) old('recovery_country_id') === (string) $c->id)>{{ $c->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-4">
                    <label for="date_of_recovery" class="form-label">Date of Seizure / Recovery</label>
                    <input type="date" id="date_of_recovery" name="date_of_recovery" value="{{ old('date_of_recovery') }}" class="form-control">
                </div>

                <div class="col-12 col-md-4">
                    <label for="state_province" class="form-label">State / Province</label>
                    <input type="text" id="state_province" name="state_province" value="{{ old('state_province') }}" class="form-control">
                </div>
                <div class="col-12 col-md-4">
                    <label for="city" class="form-label">City</label>
                    <input type="text" id="city" name="city" value="{{ old('city') }}" class="form-control">
                </div>
                <div class="col-12 col-md-4">
                    <label for="specific_location" class="form-label">Specific Recovery Location</label>
                    <input type="text" id="specific_location" name="specific_location" value="{{ old('specific_location') }}" class="form-control" placeholder="e.g. Heathrow Terminal 5 Border Desk">
                </div>

                <div class="col-12 col-md-4">
                    <label for="recovering_authority" class="form-label">Recovering Authority</label>
                    <input type="text" id="recovering_authority" name="recovering_authority" value="{{ old('recovering_authority') }}" class="form-control">
                </div>
                <div class="col-12 col-md-4">
                    <label for="reporting_agency" class="form-label">Reporting Agency</label>
                    <input type="text" id="reporting_agency" name="reporting_agency" value="{{ old('reporting_agency') }}" class="form-control">
                </div>
                <div class="col-12 col-md-4">
                    <label for="case_reference" class="form-label">Case Reference</label>
                    <input type="text" id="case_reference" name="case_reference" value="{{ old('case_reference') }}" class="form-control nis-mono">
                </div>

                <div class="col-12 col-md-6">
                    <label for="police_report_number" class="form-label">Police Report Number</label>
                    <input type="text" id="police_report_number" name="police_report_number" value="{{ old('police_report_number') }}" class="form-control nis-mono">
                </div>
                <div class="col-12 col-md-6">
                    <label for="foreign_immigration_reference" class="form-label">Foreign Immigration Reference</label>
                    <input type="text" id="foreign_immigration_reference" name="foreign_immigration_reference" value="{{ old('foreign_immigration_reference') }}" class="form-control nis-mono">
                </div>

                <div class="col-12 col-md-6">
                    <label for="circumstances" class="form-label">Circumstances of Recovery</label>
                    <textarea id="circumstances" name="circumstances" rows="3" class="form-control">{{ old('circumstances') }}</textarea>
                </div>
                <div class="col-12 col-md-6">
                    <label for="reason_for_seizure" class="form-label">Reason for Seizure (where applicable)</label>
                    <textarea id="reason_for_seizure" name="reason_for_seizure" rows="3" class="form-control">{{ old('reason_for_seizure') }}</textarea>
                </div>
                <div class="col-12">
                    <label for="narrative" class="form-label">Detailed Official Narrative</label>
                    <textarea id="narrative" name="narrative" rows="3" class="form-control" placeholder="Record full chronological context, witness statements, or foreign inspection observations...">{{ old('narrative') }}</textarea>
                </div>
            </div>
        </x-panel>

        {{-- SECTION C: Foreign Agency & Diplomatic Mission Information --}}
        <x-panel title="Section C - Foreign Agency & Diplomatic Mission Information" icon="globe-2">
            <div class="row g-3">
                <div class="col-12 col-md-6">
                    <label for="foreign_agency_id" class="form-label">Foreign Agency</label>
                    <select id="foreign_agency_id" name="foreign_agency_id" class="form-select">
                        <option value="">None / Not Applicable</option>
                        @foreach($foreignAgencies as $fa)
                            <option value="{{ $fa->id }}" @selected((string) old('foreign_agency_id') === (string) $fa->id)>{{ $fa->name }} ({{ $fa->country?->name }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-6">
                    <label for="diplomatic_mission_id" class="form-label">Nigerian Embassy / High Commission Involved</label>
                    <select id="diplomatic_mission_id" name="diplomatic_mission_id" class="form-select">
                        <option value="">None / Direct Transmission</option>
                        @foreach($diplomaticMissions as $dm)
                            <option value="{{ $dm->id }}" @selected((string) old('diplomatic_mission_id') === (string) $dm->id)>{{ $dm->name }} ({{ $dm->country?->name }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-3">
                    <label for="correspondence_reference" class="form-label">Correspondence Ref.</label>
                    <input type="text" id="correspondence_reference" name="correspondence_reference" value="{{ old('correspondence_reference') }}" class="form-control nis-mono">
                </div>
                <div class="col-6 col-md-3">
                    <label for="correspondence_date" class="form-label">Correspondence Date</label>
                    <input type="date" id="correspondence_date" name="correspondence_date" value="{{ old('correspondence_date') }}" class="form-control">
                </div>
                <div class="col-6 col-md-3">
                    <label for="transmission_date" class="form-label">Transmission Date</label>
                    <input type="date" id="transmission_date" name="transmission_date" value="{{ old('transmission_date') }}" class="form-control">
                </div>
                <div class="col-12 col-md-3">
                    <label for="transmission_method" class="form-label">Transmission Method</label>
                    <select id="transmission_method" name="transmission_method" class="form-select">
                        <option value="">Select Method</option>
                        @foreach(['Diplomatic Pouch', 'Official Courier', 'Border Handover', 'INTERPOL Channel', 'Airline Escort / Security', 'NIS Formation Dispatch'] as $m)
                            <option value="{{ $m }}" @selected(old('transmission_method') === $m)>{{ $m }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </x-panel>

        {{-- SECTION D: NIS Receipt and Handover --}}
        <x-panel title="Section D - NIS Receipt & Physical Handover" icon="file-check-2">
            <div class="row g-3">
                <div class="col-12 col-md-4">
                    <label class="form-label">Receiving Officer (Auto-Captured)</label>
                    <input type="text" class="form-control bg-light" value="{{ auth()->user()->display_identity }}" disabled>
                </div>
                <div class="col-6 col-md-4">
                    <label for="date_received" class="form-label">Date Received by NIS <span class="text-danger">*</span></label>
                    <input type="date" id="date_received" name="date_received" value="{{ old('date_received', now()->toDateString()) }}" class="form-control" required>
                </div>
                <div class="col-6 col-md-4">
                    <label for="passport_condition" class="form-label">Physical Passport Condition <span class="text-danger">*</span></label>
                    <select id="passport_condition" name="passport_condition" class="form-select" required>
                        @foreach(['Intact', 'Damaged', 'Mutilated', 'Altered/Forged', 'Water Damaged', 'Pages Missing', 'Expired'] as $cond)
                            <option value="{{ $cond }}" @selected(old('passport_condition', 'Intact') === $cond)>{{ $cond }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-12 col-md-4">
                    <label for="receiving_formation_id" class="form-label">Receiving Unit / Formation</label>
                    <select id="receiving_formation_id" name="receiving_formation_id" class="form-select">
                        @foreach($formations as $f)
                            <option value="{{ $f->id }}" @selected((string) old('receiving_formation_id', auth()->user()->formation_id) === (string) $f->id)>{{ $f->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-4">
                    <label for="source_of_receipt" class="form-label">Source of Receipt</label>
                    <input type="text" id="source_of_receipt" name="source_of_receipt" value="{{ old('source_of_receipt') }}" class="form-control" placeholder="e.g. MFA Diplomatic Bag / MMIA Command">
                </div>
                <div class="col-12 col-md-4">
                    <label for="transmitting_formation_id" class="form-label">Transmitting NIS Formation (if internal)</label>
                    <select id="transmitting_formation_id" name="transmitting_formation_id" class="form-select">
                        <option value="">External / Not Applicable</option>
                        @foreach($formations as $f)
                            <option value="{{ $f->id }}" @selected((string) old('transmitting_formation_id') === (string) $f->id)>{{ $f->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-12 col-md-3">
                    <label for="handing_over_officer_name" class="form-label">Handing-Over Officer Name</label>
                    <input type="text" id="handing_over_officer_name" name="handing_over_officer_name" value="{{ old('handing_over_officer_name') }}" class="form-control">
                </div>
                <div class="col-6 col-md-3">
                    <label for="handing_over_officer_rank" class="form-label">Handing-Over Officer Rank</label>
                    <select id="handing_over_officer_rank" name="handing_over_officer_rank" class="form-select">
                        <option value="">Select Rank</option>
                        @foreach(config('nis.ranks', []) as $cadre => $cadreRanks)
                            <optgroup label="{{ $cadre }}">
                                @foreach($cadreRanks as $rankName)
                                    <option value="{{ $rankName }}" @selected(old('handing_over_officer_rank') === $rankName)>{{ $rankName }}</option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-3">
                    <label for="handing_over_officer_service_no" class="form-label">Handing-Over NIS No. (5 Digits)</label>
                    <input type="text" id="handing_over_officer_service_no" name="handing_over_officer_service_no" value="{{ old('handing_over_officer_service_no') }}" class="form-control nis-mono" inputmode="numeric" pattern="[0-9]{5}" maxlength="5" data-digits-only="5" placeholder="e.g. 10004">
                </div>
                <div class="col-12 col-md-3">
                    <label for="handover_reference" class="form-label">Handover Reference</label>
                    <input type="text" id="handover_reference" name="handover_reference" value="{{ old('handover_reference') }}" class="form-control nis-mono">
                </div>

                <div class="col-12">
                    <label for="accompanying_documents_summary" class="form-label">Accompanying Documents Summary</label>
                    <textarea id="accompanying_documents_summary" name="accompanying_documents_summary" rows="2" class="form-control" placeholder="List enclosed police reports, Note Verbale, seizure forms, etc.">{{ old('accompanying_documents_summary') }}</textarea>
                </div>
            </div>
        </x-panel>

        {{-- SECTION E: Supporting Documents --}}
        <x-panel title="Section E - Encrypted Supporting Documents (PDF, JPG, PNG - Max 10 MB)" icon="paperclip">
            <div class="row g-3 mb-3">
                <div class="col-12 col-md-4">
                    <label for="biodata_scan" class="form-label">Scanned Passport Biodata Page</label>
                    <input type="file" id="biodata_scan" name="biodata_scan" class="form-control" accept=".pdf,.jpg,.jpeg,.png">
                </div>
                <div class="col-12 col-md-4">
                    <label for="passport_photo" class="form-label">Passport Holder Photograph</label>
                    <input type="file" id="passport_photo" name="passport_photo" class="form-control" accept=".jpg,.jpeg,.png">
                </div>
                <div class="col-12 col-md-4">
                    <label for="cover_scan" class="form-label">Passport Cover Image</label>
                    <input type="file" id="cover_scan" name="cover_scan" class="form-control" accept=".pdf,.jpg,.jpeg,.png">
                </div>
            </div>

            <div class="border-top pt-3">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="small fw-semibold">Additional Supporting Reports & Correspondence</span>
                    <button type="button" id="addSupportingDocBtn" class="btn-nis-secondary btn-nis-sm">
                        <i data-lucide="plus" style="width:14px;height:14px;"></i>
                        <span>Add Document</span>
                    </button>
                </div>
                <div id="supportingDocsContainer" class="d-flex flex-column gap-2"></div>
            </div>

            <template id="supportingDocRowTemplate">
                <div class="nis-doc-row row g-2 align-items-end p-2 border rounded bg-light">
                    <div class="col-12 col-md-3">
                        <label class="form-label">Document Type</label>
                        <select name="supporting_document_types[]" class="form-select form-select-sm">
                            @foreach($documentTypes as $val => $lbl)
                                <option value="{{ $val }}">{{ $lbl }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12 col-md-4">
                        <label class="form-label">Document Title</label>
                        <input type="text" name="supporting_document_titles[]" class="form-control form-control-sm" placeholder="e.g. UK Border Force Seizure Report">
                    </div>
                    <div class="col-10 col-md-4">
                        <label class="form-label">File</label>
                        <input type="file" name="supporting_documents[]" class="form-control form-control-sm" accept=".pdf,.jpg,.jpeg,.png">
                    </div>
                    <div class="col-2 col-md-1 text-end">
                        <button type="button" data-remove-doc-row class="btn-nis-secondary btn-nis-sm" aria-label="Remove document">
                            <i data-lucide="trash-2" style="width:14px;height:14px;"></i>
                        </button>
                    </div>
                </div>
            </template>
        </x-panel>

        {{-- Submission Action Bar --}}
        <div class="nis-panel">
            <div class="nis-panel-body d-flex flex-column flex-sm-row justify-content-between align-items-stretch align-items-sm-center gap-2">
                <div class="small text-muted">
                    Review all entries before submission. Once registered, historical passport records cannot be silently altered or deleted.
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <button type="submit" name="save_mode" value="draft" class="btn-nis-secondary">
                        <i data-lucide="save" style="width:15px;height:15px;"></i>
                        <span>Save as Draft</span>
                    </button>
                    <button type="submit" name="save_mode" value="submit" class="btn-nis-primary">
                        <i data-lucide="check-circle-2" style="width:15px;height:15px;"></i>
                        <span>Complete Registration & Generate QR</span>
                    </button>
                </div>
            </div>
        </div>
    </form>
@endsection
