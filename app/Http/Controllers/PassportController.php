<?php

namespace App\Http\Controllers;

use App\Enums\DocumentType;
use App\Enums\PassportStatus;
use App\Http\Requests\StorePassportRequest;
use App\Models\Country;
use App\Models\DiplomaticMission;
use App\Models\ForeignAgency;
use App\Models\Formation;
use App\Models\Passport;
use App\Models\PassportDocument;
use App\Models\PassportType;
use App\Models\RecoveryCategory;
use App\Models\StorageRoom;
use App\Services\AuditService;
use App\Services\DocumentSecurityService;
use App\Services\PassportRegistrationService;
use Barryvdh\DomPDF\Facade\Pdf;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PassportController extends Controller
{
    public function __construct(
        private readonly PassportRegistrationService $registrationService,
        private readonly DocumentSecurityService $documentService,
        private readonly AuditService $audit
    ) {}

    public function index(Request $request): View
    {
        abort_unless($request->user()->can('passports.view'), 403);

        $query = Passport::query()
            ->with([
                'holder.nationality',
                'issuingCountry',
                'passportType',
                'recoveryRecord.recoveryCountry',
                'recoveryRecord.category',
                'currentStorageLocation',
                'currentCustodian',
            ]);

        $filtersApplied = false;

        if ($search = trim((string) $request->input('q'))) {
            $filtersApplied = true;
            $numberHash = Passport::hashNumber($search);
            $query->where(function ($q) use ($search, $numberHash) {
                $q->where('tracking_number', 'like', "%{$search}%")
                    ->orWhere('passport_number_hash', $numberHash)
                    ->orWhere('passport_number_masked', 'like', "%{$search}%")
                    ->orWhereHas('holder', function ($hq) use ($search) {
                        $hq->where('surname', 'like', "%{$search}%")
                            ->orWhere('other_names', 'like', "%{$search}%");
                    })
                    ->orWhereHas('recoveryRecord', function ($rq) use ($search) {
                        $rq->where('case_reference', 'like', "%{$search}%")
                            ->orWhere('police_report_number', 'like', "%{$search}%")
                            ->orWhere('foreign_immigration_reference', 'like', "%{$search}%");
                    })
                    ->orWhereHas('currentStorageLocation', function ($sq) use ($search) {
                        $sq->where('location_code', 'like', "%{$search}%");
                    });
            });
        }

        if ($status = $request->input('status')) {
            $filtersApplied = true;
            $query->where('operational_status', $status);
        }

        if ($nationalityId = $request->input('nationality_id')) {
            $filtersApplied = true;
            $query->whereHas('holder', fn ($hq) => $hq->where('nationality_country_id', $nationalityId));
        }

        if ($issuingCountryId = $request->input('issuing_country_id')) {
            $filtersApplied = true;
            $query->where('issuing_country_id', $issuingCountryId);
        }

        if ($recoveryCountryId = $request->input('recovery_country_id')) {
            $filtersApplied = true;
            $query->whereHas('recoveryRecord', fn ($rq) => $rq->where('recovery_country_id', $recoveryCountryId));
        }

        if ($recoveryCategoryId = $request->input('recovery_category_id')) {
            $filtersApplied = true;
            $query->whereHas('recoveryRecord', fn ($rq) => $rq->where('recovery_category_id', $recoveryCategoryId));
        }

        if ($roomId = $request->input('storage_room_id')) {
            $filtersApplied = true;
            $query->whereHas('currentStorageLocation', fn ($sq) => $sq->where('storage_room_id', $roomId));
        }

        if ($request->boolean('drafts_only')) {
            $query->where('is_draft', true);
        }

        if ($request->boolean('holds_only')) {
            $query->where(fn ($q) => $q->where('has_legal_hold', true)->orWhere('has_investigative_hold', true));
        }

        $passports = $query->latest()->paginate(20)->withQueryString();

        // Audit sensitive searches
        if ($filtersApplied) {
            $this->audit->log(
                category: 'passport',
                action: 'passport_search',
                description: "Officer {$request->user()->service_number} executed passport search.",
                metadata: [
                    'filters' => array_filter($request->only(['q', 'status', 'nationality_id', 'issuing_country_id', 'recovery_country_id', 'storage_room_id'])),
                    'results_count' => $passports->total(),
                ],
                actor: $request->user()
            );
        }

        return view('passports.index', [
            'passports' => $passports,
            'statuses' => PassportStatus::options(),
            'countries' => Country::where('is_active', true)->orderBy('name')->get(),
            'recoveryCategories' => RecoveryCategory::where('is_active', true)->orderBy('name')->get(),
            'storageRooms' => StorageRoom::where('is_active', true)->orderBy('code')->get(),
            'isSearchMode' => $request->routeIs('passports.search'),
        ]);
    }

    public function create(Request $request): View
    {
        abort_unless($request->user()->can('passports.create'), 403);

        return view('passports.create', $this->formLookups());
    }

    public function store(StorePassportRequest $request): RedirectResponse
    {
        $asDraft = $request->input('save_mode') === 'draft';

        try {
            $passport = $this->registrationService->register(
                data: $request->validated(),
                files: [
                    'passport_photo' => $request->file('passport_photo'),
                    'biodata_scan' => $request->file('biodata_scan'),
                    'cover_scan' => $request->file('cover_scan'),
                    'supporting_documents' => $request->file('supporting_documents', []),
                    'supporting_document_types' => $request->input('supporting_document_types', []),
                    'supporting_document_titles' => $request->input('supporting_document_titles', []),
                ],
                officer: $request->user(),
                asDraft: $asDraft
            );
        } catch (DomainException|\RuntimeException $e) {
            return back()->withInput()->withErrors(['passport_number' => $e->getMessage()]);
        }

        if ($asDraft) {
            return redirect()
                ->route('passports.edit-draft', $passport)
                ->with('success', "Draft registration {$passport->tracking_number} saved. Complete remaining fields and submit when ready.");
        }

        return redirect()
            ->route('passports.show', $passport)
            ->with('success', "Passport {$passport->tracking_number} registered successfully. Please assign a physical storage location below.");
    }

    public function editDraft(Request $request, Passport $passport): View|RedirectResponse
    {
        abort_unless($request->user()->can('passports.create'), 403);

        if (! $passport->is_draft) {
            return redirect()->route('passports.show', $passport)
                ->with('warning', 'Finalised passport records cannot be directly edited to preserve historical accountability.');
        }

        $passport->load(['holder', 'recoveryRecord', 'documents']);

        return view('passports.edit-draft', array_merge($this->formLookups(), [
            'passport' => $passport,
        ]));
    }

    public function finalizeDraft(Request $request, Passport $passport): RedirectResponse
    {
        abort_unless($request->user()->can('passports.create'), 403);

        $maxKb = (int) config('nis.documents.max_upload_kb', 10240);
        $validated = $request->validate([
            'surname' => ['required', 'string', 'max:120'],
            'other_names' => ['required', 'string', 'max:160'],
            'date_of_birth' => ['nullable', 'date', 'before:today'],
            'sex' => ['required', 'in:M,F,X'],
            'nationality_country_id' => ['required', 'integer', 'exists:countries,id'],
            'place_of_birth' => ['nullable', 'string', 'max:150'],
            'date_of_issue' => ['nullable', 'date', 'before_or_equal:today'],
            'expiry_date' => array_filter([
                'nullable',
                'date',
                $request->filled('date_of_issue') ? 'after:date_of_issue' : null,
            ]),
            'place_of_issue' => ['nullable', 'string', 'max:150'],
            'issuing_authority' => ['nullable', 'string', 'max:180'],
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
            'foreign_agency_id' => ['nullable', 'integer', 'exists:foreign_agencies,id'],
            'diplomatic_mission_id' => ['nullable', 'integer', 'exists:diplomatic_missions,id'],
            'correspondence_reference' => ['nullable', 'string', 'max:120'],
            'narrative' => ['nullable', 'string', 'max:8000'],
            'passport_condition' => ['required', 'in:Intact,Damaged,Mutilated,Altered/Forged,Water Damaged,Pages Missing,Expired'],
            'handover_reference' => ['nullable', 'string', 'max:120'],
            'accompanying_documents_summary' => ['nullable', 'string', 'max:2000'],
            'supporting_documents' => ['nullable', 'array', 'max:10'],
            'supporting_documents.*' => ['file', 'mimes:pdf,jpg,jpeg,png', "max:{$maxKb}"],
        ]);

        try {
            $passport = $this->registrationService->finalizeDraft($passport, $validated, [
                'supporting_documents' => $request->file('supporting_documents', []),
            ], $request->user());
        } catch (DomainException|\RuntimeException $e) {
            return back()->withInput()->withErrors(['error' => $e->getMessage()]);
        }

        return redirect()->route('passports.show', $passport)
            ->with('success', "Draft passport {$passport->tracking_number} has been finalised and formally registered.");
    }

    public function show(Request $request, Passport $passport): View
    {
        abort_unless($request->user()->can('passports.view'), 403);

        $passport->load([
            'holder.nationality',
            'issuingCountry',
            'passportType',
            'recoveryRecord.category',
            'recoveryRecord.recoveryCountry',
            'recoveryRecord.foreignAgency.country',
            'recoveryRecord.diplomaticMission.country',
            'currentStorageLocation.room',
            'currentStorageLocation.cabinet',
            'currentStorageLocation.shelf',
            'currentStorageLocation.box',
            'currentStorageLocation.envelope',
            'storageLocations.assignedBy',
            'storageLocations.vacatedBy',
            'currentCustodian',
            'activeCustodyAssignment.custodian',
            'custodyTransactions.initiatingOfficer',
            'custodyTransactions.receivingOfficer',
            'custodyTransactions.approvingOfficer',
            'custodyTransactions.previousCustodian',
            'custodyTransactions.newCustodian',
            'custodyTransactions.previousLocation',
            'custodyTransactions.newLocation',
            'transferRequests.fromOfficer',
            'transferRequests.toOfficer',
            'documents.uploader',
            'investigationCases.leadInvestigator',
            'investigationLinks.investigationCase',
            'releaseRequests.requester',
            'releaseRequests.receipt',
            'receivingOfficer',
            'receivingFormation',
            'transmittingFormation',
            'registrar',
        ]);

        $revealUnmasked = false;
        if ($request->boolean('reveal') && $request->user()->can('passports.view_unmasked')) {
            $revealUnmasked = true;
            $this->audit->log(
                category: 'passport',
                action: 'passport_unmasked_viewed',
                description: "Officer {$request->user()->display_identity} viewed unmasked passport number for {$passport->tracking_number}.",
                auditable: $passport,
                actor: $request->user()
            );
        } else {
            $this->audit->log(
                category: 'passport',
                action: 'passport_record_viewed',
                description: "Officer {$request->user()->service_number} viewed passport record {$passport->tracking_number}.",
                auditable: $passport,
                actor: $request->user()
            );
        }

        // Opaque QR code URL (contains ONLY random token, zero PII!)
        $qrResolveUrl = route('qr.resolve', ['token' => $passport->qr_token]);
        $qrSvg = (string) QrCode::format('svg')->size(150)->margin(1)->generate($qrResolveUrl);

        $canAssignStorage = $request->user()->can('storage.assign') || $request->user()->can('custody.return');
        $canInitiateCustody = $request->user()->can('custody.initiate');

        $availableRooms = $canAssignStorage
            ? StorageRoom::query()
                ->with(['cabinets.shelves.boxes.envelopes' => function ($q) {
                    $q->where('is_active', true)->whereDoesntHave('activeLocation');
                }])
                ->where('is_active', true)
                ->orderBy('code')
                ->get()
            : collect();

        return view('passports.show', [
            'passport' => $passport,
            'revealUnmasked' => $revealUnmasked,
            'qrSvg' => $qrSvg,
            'documentTypes' => DocumentType::options(),
            'availableRooms' => $availableRooms,
            'officers' => $canInitiateCustody ? \App\Models\User::where('account_status', 'active')->select(['id', 'name', 'rank', 'service_number'])->orderBy('name')->get() : collect(),
            'formations' => $canInitiateCustody ? Formation::where('is_active', true)->select(['id', 'name', 'code'])->orderBy('name')->get() : collect(),
            'foreignAgencies' => $canInitiateCustody ? ForeignAgency::where('is_active', true)->select(['id', 'name', 'code'])->orderBy('name')->get() : collect(),
            'diplomaticMissions' => $canInitiateCustody ? DiplomaticMission::where('is_active', true)->select(['id', 'name', 'code'])->orderBy('name')->get() : collect(),
        ]);
    }

    public function uploadDocument(Request $request, Passport $passport): RedirectResponse
    {
        abort_unless($request->user()->can('documents.upload'), 403);

        $maxKb = (int) config('nis.documents.max_upload_kb', 10240);
        $validDocTypes = array_keys(DocumentType::options());
        $validated = $request->validate([
            'document_type' => ['required', 'string', 'in:'.implode(',', $validDocTypes)],
            'title' => ['required', 'string', 'max:180'],
            'document_file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', "max:{$maxKb}"],
        ]);

        $docType = DocumentType::tryFrom($validated['document_type']) ?? DocumentType::OTHER;

        try {
            $this->documentService->storePassportDocument(
                $passport,
                $request->file('document_file'),
                $docType,
                $validated['title'],
                $request->user()
            );
        } catch (\RuntimeException $e) {
            return back()->withErrors(['document_file' => $e->getMessage()]);
        }

        return back()->with('success', 'Supporting document uploaded and encrypted in the private document vault.');
    }

    public function downloadDocument(Request $request, Passport $passport, PassportDocument $document): StreamedResponse
    {
        abort_unless($request->user()->can('documents.download'), 403);
        abort_unless($document->passport_id === $passport->id, 404);

        return $this->documentService->streamPassportDocument(
            $document,
            $request->user(),
            inline: $request->boolean('inline')
        );
    }

    public function acknowledgement(Request $request, Passport $passport): Response
    {
        abort_unless($request->user()->can('passports.view'), 403);

        $passport->load([
            'holder.nationality',
            'issuingCountry',
            'passportType',
            'recoveryRecord.category',
            'recoveryRecord.recoveryCountry',
            'recoveryRecord.foreignAgency',
            'recoveryRecord.diplomaticMission',
            'receivingOfficer',
            'receivingFormation',
            'currentStorageLocation',
        ]);

        $qrSvg = base64_encode((string) QrCode::format('svg')->size(120)->margin(1)->generate(route('qr.resolve', ['token' => $passport->qr_token])));

        if ($request->boolean('pdf')) {
            $pdf = Pdf::loadView('passports.acknowledgement-pdf', [
                'passport' => $passport,
                'qrSvgBase64' => $qrSvg,
            ]);

            return $pdf->download("Registration-Acknowledgement-{$passport->tracking_number}.pdf");
        }

        return response()->view('passports.acknowledgement', [
            'passport' => $passport,
            'qrSvgBase64' => $qrSvg,
        ]);
    }

    private function formLookups(): array
    {
        return [
            'countries' => Country::where('is_active', true)->orderBy('name')->get(),
            'passportTypes' => PassportType::where('is_active', true)->orderBy('name')->get(),
            'recoveryCategories' => RecoveryCategory::where('is_active', true)->orderBy('name')->get(),
            'formations' => Formation::where('is_active', true)->orderBy('name')->get(),
            'foreignAgencies' => ForeignAgency::with('country')->where('is_active', true)->orderBy('name')->get(),
            'diplomaticMissions' => DiplomaticMission::with('country')->where('is_active', true)->orderBy('name')->get(),
            'documentTypes' => DocumentType::options(),
        ];
    }
}
