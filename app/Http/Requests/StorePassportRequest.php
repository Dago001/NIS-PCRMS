<?php

namespace App\Http\Requests;

use App\Enums\DocumentType;
use App\Support\NisValidation;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePassportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('passports.create') ?? false;
    }

    public function rules(): array
    {
        $maxKb = (int) config('nis.documents.max_upload_kb', 10240);
        $validDocTypes = array_keys(DocumentType::options());

        return [
            // Section A: Passport Identification
            'passport_number' => ['required', 'string', 'min:4', 'max:32', 'regex:/^[A-Za-z0-9\-\s]+$/'],
            'passport_type_id' => ['required', 'integer', 'exists:passport_types,id'],
            'issuing_country_id' => ['required', 'integer', 'exists:countries,id'],
            'nationality_country_id' => ['required', 'integer', 'exists:countries,id'],
            'surname' => ['required', 'string', 'max:120'],
            'other_names' => ['required', 'string', 'max:160'],
            'date_of_birth' => ['nullable', 'date', 'before:today'],
            'sex' => ['required', 'in:M,F,X'],
            'place_of_birth' => ['nullable', 'string', 'max:150'],
            'date_of_issue' => ['nullable', 'date', 'before_or_equal:today'],
            'expiry_date' => array_filter([
                'nullable',
                'date',
                $this->filled('date_of_issue') ? 'after:date_of_issue' : null,
            ]),
            'place_of_issue' => ['nullable', 'string', 'max:150'],
            'issuing_authority' => ['nullable', 'string', 'max:180'],
            'holder_phone' => NisValidation::phoneRules(required: false),
            'holder_email' => ['nullable', 'email', 'max:150'],
            'holder_address' => ['nullable', 'string', 'max:300'],

            // Section B: Recovery & Seizure Details
            'recovery_category_id' => ['required', 'integer', 'exists:recovery_categories,id'],
            'recovery_country_id' => ['required', 'integer', 'exists:countries,id'],
            'state_province' => ['nullable', 'string', 'max:120'],
            'city' => ['nullable', 'string', 'max:120'],
            'specific_location' => ['nullable', 'string', 'max:255'],
            'date_of_recovery' => ['nullable', 'date', 'before_or_equal:today'],
            'circumstances' => ['nullable', 'string', 'max:4000'],
            'reason_for_seizure' => ['nullable', 'string', 'max:2000'],
            'recovering_authority' => ['nullable', 'string', 'max:180'],
            'reporting_agency' => ['nullable', 'string', 'max:180'],
            'case_reference' => ['nullable', 'string', 'max:120'],
            'police_report_number' => ['nullable', 'string', 'max:120'],
            'foreign_immigration_reference' => ['nullable', 'string', 'max:120'],
            'narrative' => ['nullable', 'string', 'max:8000'],

            // Section C: Foreign Agency Information
            'foreign_agency_id' => ['nullable', 'integer', 'exists:foreign_agencies,id'],
            'diplomatic_mission_id' => ['nullable', 'integer', 'exists:diplomatic_missions,id'],
            'correspondence_reference' => ['nullable', 'string', 'max:120'],
            'correspondence_date' => ['nullable', 'date', 'before_or_equal:today'],
            'transmission_date' => ['nullable', 'date', 'before_or_equal:today'],
            'transmission_method' => ['nullable', 'string', 'max:80'],

            // Section D: NIS Receipt & Handover
            'date_received' => ['required', 'date', 'before_or_equal:today'],
            'receiving_formation_id' => ['nullable', 'integer', 'exists:formations,id'],
            'source_of_receipt' => ['nullable', 'string', 'max:150'],
            'transmitting_formation_id' => ['nullable', 'integer', 'exists:formations,id'],
            'handing_over_officer_name' => ['nullable', 'string', 'max:140'],
            'handing_over_officer_rank' => ['nullable', 'string', 'max:80'],
            'handing_over_officer_service_no' => NisValidation::nisNumberRules(required: false),
            'handover_reference' => ['nullable', 'string', 'max:120'],
            'passport_condition' => ['required', 'in:Intact,Damaged,Mutilated,Altered/Forged,Water Damaged,Pages Missing,Expired'],
            'accompanying_documents_summary' => ['nullable', 'string', 'max:2000'],

            // Section E: Supporting Documents
            'passport_photo' => ['nullable', 'file', 'mimes:jpg,jpeg,png', "max:{$maxKb}"],
            'biodata_scan' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', "max:{$maxKb}"],
            'cover_scan' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', "max:{$maxKb}"],
            'supporting_documents' => ['nullable', 'array', 'max:10'],
            'supporting_documents.*' => ['file', 'mimes:pdf,jpg,jpeg,png', "max:{$maxKb}"],
            'supporting_document_types' => ['nullable', 'array', 'max:10'],
            'supporting_document_types.*' => ['nullable', 'string', Rule::in($validDocTypes)],
            'supporting_document_titles' => ['nullable', 'array', 'max:10'],
            'supporting_document_titles.*' => ['nullable', 'string', 'max:180'],

            // Duplicate Exception & Draft Action
            'duplicate_exception_approved' => ['nullable', 'boolean'],
            'duplicate_exception_reason' => ['nullable', 'required_if:duplicate_exception_approved,1', 'string', 'max:1000'],
            'save_mode' => ['nullable', 'in:submit,draft'],
        ];
    }

    public function messages(): array
    {
        return NisValidation::messages();
    }
}
