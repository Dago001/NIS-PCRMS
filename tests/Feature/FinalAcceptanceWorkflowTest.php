<?php

namespace Tests\Feature;

use App\Enums\PassportStatus;
use App\Models\AuditLog;
use App\Models\Country;
use App\Models\DiplomaticMission;
use App\Models\ForeignAgency;
use App\Models\Formation;
use App\Models\InvestigationCase;
use App\Models\Passport;
use App\Models\PassportType;
use App\Models\RecoveryCategory;
use App\Models\ReleaseReceipt;
use App\Models\ReleaseRequest;
use App\Models\StorageEnvelope;
use App\Models\TransferRequest;
use App\Models\User;
use App\Services\AuditService;
use Database\Seeders\ReferenceDataSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FinalAcceptanceWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private array $officers = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(ReferenceDataSeeder::class);
        Storage::fake('private_documents');

        $formation = Formation::where('code', 'NIS-DFU-HQ')->first();

        $specs = [
            'records' => ['Records Officer', 'NIS/TEST/001', 'CSI', 'Folake Test'],
            'custody' => ['Custody Officer', 'NIS/TEST/002', 'SI', 'Ibrahim Test'],
            'investigator' => ['Investigating Officer', 'NIS/TEST/003', 'DSI', 'Ngozi Test'],
            'release' => ['Release Officer', 'NIS/TEST/004', 'ASI', 'Tunde Test'],
            'commander' => ['Unit Commander', 'NIS/TEST/005', 'ACI', 'Chukwuemeka Test'],
            'audit' => ['Audit Officer', 'NIS/TEST/006', 'CSI', 'Zainab Test'],
        ];

        foreach ($specs as $key => [$role, $svc, $rank, $name]) {
            $u = User::create([
                'name' => $name,
                'service_number' => $svc,
                'rank' => $rank,
                'department' => 'Investigation & Compliance',
                'unit' => 'Document Fraud Unit',
                'formation_id' => $formation?->id,
                'email' => "{$key}@nis-test.local",
                'password' => Hash::make('StrongPass#2026!'),
                'account_status' => 'active',
                'email_verified_at' => now(),
                'password_changed_at' => now(),
            ]);
            $u->assignRole($role);
            $this->officers[$key] = $u;
        }
    }

    public function test_complete_22_step_end_to_end_passport_custody_lifecycle(): void
    {
        $nigeria = Country::where('iso2', 'NG')->firstOrFail();
        $uk = Country::where('iso2', 'GB')->firstOrFail();
        $passportType = PassportType::where('code', 'NG-STD')->firstOrFail();
        $seizedCat = RecoveryCategory::where('code', 'SEIZED_ABROAD')->firstOrFail();
        $ukbf = ForeignAgency::where('code', 'UK-BF')->firstOrFail();
        $londonMission = DiplomaticMission::where('code', 'NHC-LON')->firstOrFail();
        $envelopes = StorageEnvelope::orderBy('id')->take(2)->get();

        // Build a valid minimal PDF file for supporting document upload
        $fakePdf = UploadedFile::fake()->createWithContent(
            'ukbf-seizure-report.pdf',
            "%PDF-1.4\n1 0 obj << /Type /Catalog >> endobj\ntrailer << /Root 1 0 R >>\n%%EOF"
        );

        // STEPS 1-6: Authorised Records Officer registers recovered passport + uploads supporting document
        $registerResponse = $this->actingAs($this->officers['records'])
            ->post(route('passports.store'), [
                'passport_number' => 'SYN88291044',
                'passport_type_id' => $passportType->id,
                'issuing_country_id' => $nigeria->id,
                'nationality_country_id' => $nigeria->id,
                'surname' => 'OKORO',
                'other_names' => 'Babatunde Synthetic',
                'date_of_birth' => '1990-05-14',
                'sex' => 'M',
                'date_of_issue' => '2022-06-01',
                'expiry_date' => '2027-05-31',
                'place_of_issue' => 'Abuja',
                'issuing_authority' => 'Nigeria Immigration Service',
                'recovery_category_id' => $seizedCat->id,
                'recovery_country_id' => $uk->id,
                'city' => 'London',
                'specific_location' => 'Heathrow Terminal 5',
                'date_of_recovery' => now()->subDays(10)->toDateString(),
                'circumstances' => 'Seized during secondary border inspection and transmitted via High Commission.',
                'recovering_authority' => 'UK Border Force',
                'case_reference' => 'UKBF-2026-9901',
                'police_report_number' => 'MET-2026-4511',
                'foreign_agency_id' => $ukbf->id,
                'diplomatic_mission_id' => $londonMission->id,
                'correspondence_reference' => 'NHC-LON-BAG-044',
                'transmission_method' => 'Diplomatic Pouch',
                'date_received' => now()->subDays(2)->toDateString(),
                'source_of_receipt' => 'Nigeria High Commission London Diplomatic Bag',
                'passport_condition' => 'Intact',
                'biodata_scan' => $fakePdf,
                'save_mode' => 'submit',
            ]);

        $passport = Passport::firstOrFail();
        $registerResponse->assertRedirect(route('passports.show', $passport));
        $this->assertMatchesRegularExpression('/^DFU-\d{4}-\d{6}$/', $passport->tracking_number);
        $this->assertSame(48, strlen($passport->qr_token));
        $this->assertStringNotContainsString('SYN88291044', $passport->qr_token);
        $this->assertStringNotContainsString('OKORO', $passport->qr_token);
        $this->assertSame(PassportStatus::REGISTERED, $passport->operational_status);
        $this->assertCount(1, $passport->documents);

        // STEP 7: Custody Officer assigns passport to specific Room -> Cabinet -> Shelf -> Box -> Envelope
        $this->actingAs($this->officers['custody'])
            ->post(route('storage.assign', $passport), [
                'storage_envelope_id' => $envelopes[0]->id,
                'reason' => 'Initial intake vault storage placement',
            ])
            ->assertRedirect();

        $passport->refresh();
        $this->assertSame(PassportStatus::IN_STORAGE, $passport->operational_status);
        $this->assertNotNull($passport->current_storage_location_id);
        $this->assertSame($envelopes[0]->id, $passport->current_envelope_id);

        // STEP 8: Another authorised officer searches by exact passport number (HMAC hash) AND by surname (verifying masked-only output)
        $this->actingAs($this->officers['investigator'])
            ->get(route('passports.search', ['q' => 'SYN88291044']))
            ->assertOk()
            ->assertSee($passport->tracking_number)
            ->assertSee($passport->passport_number_masked);

        $this->actingAs($this->officers['investigator'])
            ->get(route('passports.search', ['q' => 'OKORO']))
            ->assertOk()
            ->assertSee($passport->tracking_number)
            ->assertSee($passport->passport_number_masked)
            ->assertDontSee('SYN88291044');

        $this->actingAs($this->officers['investigator'])
            ->get(route('qr.resolve', ['token' => $passport->qr_token]))
            ->assertRedirect(route('passports.show', $passport));

        // STEPS 9-10: Passport retrieved from storage & transferred to Investigating Officer with recorded handover acknowledgement
        $this->actingAs($this->officers['custody'])
            ->post(route('custody.initiate'), [
                'passport_id' => $passport->id,
                'transfer_type' => 'retrieval',
                'to_officer_id' => $this->officers['investigator']->id,
                'reason' => 'Forensic biodata verification and investigation review',
                'expected_return_at' => now()->addDays(7)->format('Y-m-d H:i:s'),
            ])
            ->assertRedirect();

        $transfer = TransferRequest::where('passport_id', $passport->id)->firstOrFail();
        $this->assertSame('pending_acknowledgement', $transfer->status);
        // Transfer MUST NOT complete before receiving officer acknowledges custody!
        $this->assertNotSame($this->officers['investigator']->id, $passport->fresh()->current_custodian_id);

        $this->actingAs($this->officers['investigator'])
            ->post(route('custody.acknowledge', $transfer), [
                'acknowledgement_notes' => 'Physically received sealed passport pouch.',
            ])
            ->assertRedirect();

        $passport->refresh();
        $this->assertSame('completed', $transfer->fresh()->status);
        $this->assertSame($this->officers['investigator']->id, $passport->current_custodian_id);
        $this->assertNull($passport->current_storage_location_id);

        // STEP 11: Investigation documented, Legal Hold imposed (blocking release), then cleared & lifted by Unit Commander
        $this->actingAs($this->officers['investigator'])
            ->post(route('investigations.store'), [
                'title' => 'Forensic Verification of Seized Passport '.$passport->tracking_number,
                'lead_investigator_id' => $this->officers['investigator']->id,
                'investigation_date' => now()->toDateString(),
                'nature_of_investigation' => 'Travel Document Authenticity Check',
                'summary' => 'Verifying security features and chip authenticity.',
                'passport_ids' => [$passport->id],
                'initial_hold_type' => 'legal_hold',
                'hold_reason' => 'Pending forensic laboratory authentication report.',
            ])
            ->assertRedirect();

        $case = InvestigationCase::firstOrFail();
        $passport->refresh();
        $this->assertTrue($passport->has_legal_hold);
        $this->assertSame(PassportStatus::UNDER_LEGAL_HOLD, $passport->operational_status);

        // Verify release is strictly BLOCKED while hold is active
        $this->actingAs($this->officers['release'])
            ->post(route('releases.store'), [
                'passport_id' => $passport->id,
                'claimant_full_name' => 'OKORO Babatunde Synthetic',
                'claimant_relationship' => 'holder',
                'claimant_id_type' => 'NIN',
                'claimant_id_number' => 'NIN1122334455',
                'entitlement_basis' => 'Rightful holder requesting collection.',
            ])
            ->assertSessionHasErrors('passport_id');

        // Document forensic finding & lift hold with authorised Unit Commander approval
        $this->actingAs($this->officers['investigator'])
            ->post(route('investigations.notes.store', $case), [
                'note_type' => 'finding',
                'content' => 'Document passed UV, MRZ, and biometric chip authentication. No fraud detected.',
            ])
            ->assertRedirect();

        $link = $case->passportLinks()->firstOrFail();
        $this->actingAs($this->officers['commander'])
            ->post(route('investigations.lift-hold', $link), [
                'hold_lift_reason' => 'Forensic lab confirmed document authenticity; cleared for return and release.',
            ])
            ->assertRedirect();

        $this->actingAs($this->officers['investigator'])
            ->put(route('investigations.update', $case), [
                'status' => 'closed',
                'outcome' => 'Document verified genuine; cleared for authorised release.',
            ])
            ->assertRedirect();

        $passport->refresh();
        $this->assertFalse($passport->has_legal_hold);

        // STEPS 12-13: Return passport to storage in a NEW physical storage location
        $this->actingAs($this->officers['custody'])
            ->post(route('custody.return', $passport), [
                'storage_envelope_id' => $envelopes[1]->id,
                'reason' => 'Returned to vault after forensic clearance',
            ])
            ->assertRedirect();

        $passport->refresh();
        $this->assertSame(PassportStatus::IN_STORAGE, $passport->operational_status);
        $this->assertSame($envelopes[1]->id, $passport->current_envelope_id);
        $this->assertCount(2, $passport->storageLocations);
        $this->assertSame(1, $passport->storageLocations()->where('is_active', true)->count());

        // STEPS 14-16: Claimant requests collection -> Identity, Entitlement, and Hold checks verified
        $this->actingAs($this->officers['release'])
            ->post(route('releases.store'), [
                'passport_id' => $passport->id,
                'claimant_full_name' => 'OKORO Babatunde Synthetic',
                'claimant_relationship' => 'holder',
                'claimant_id_type' => 'National Identification Number (NIN)',
                'claimant_id_number' => 'NIN1122334455',
                'claimant_phone' => '+2348000001234',
                'entitlement_basis' => 'Verified rightful passport holder after cleared investigation.',
            ])
            ->assertRedirect();

        $releaseRequest = ReleaseRequest::where('passport_id', $passport->id)->firstOrFail();
        $this->assertSame(PassportStatus::AWAITING_VERIFICATION, $passport->fresh()->operational_status);

        $this->actingAs($this->officers['release'])
            ->post(route('releases.verify', $releaseRequest), [
                'identity_verified' => 1,
                'entitlement_verified' => 1,
                'identity_verification_method' => 'Original NIN Slip & Biodata Photo Verification',
                'identity_findings' => 'Claimant matches passport biodata and photograph.',
                'entitlement_verification_method' => 'DFU Case Clearance Review',
                'entitlement_findings' => 'Investigation closed with full release clearance.',
            ])
            ->assertRedirect();

        $releaseRequest->refresh();
        $this->assertTrue($releaseRequest->identity_verified);
        $this->assertTrue($releaseRequest->entitlement_verified);
        $this->assertTrue($releaseRequest->hold_check_passed);
        $this->assertSame('pending_approval', $releaseRequest->status);
        $this->assertSame(PassportStatus::AWAITING_RELEASE_APPROVAL, $passport->fresh()->operational_status);

        // STEP 17: Authorised supervisor (Unit Commander) approves release
        $this->actingAs($this->officers['commander'])
            ->post(route('releases.approve', $releaseRequest), [
                'decision' => 'approved',
                'remarks' => 'All verifications and clearance checks satisfied. Release authorised.',
            ])
            ->assertRedirect();

        $this->assertSame('approved', $releaseRequest->fresh()->status);
        $this->assertSame(PassportStatus::APPROVED_FOR_RELEASE, $passport->fresh()->operational_status);

        // STEPS 18-21: Releasing officer documents handover, recipient acknowledges, receipt generated, status -> RELEASED
        $this->actingAs($this->officers['release'])
            ->post(route('releases.execute', $releaseRequest), [
                'recipient_acknowledgement_ref' => 'SIGN-BOOK-2026-119',
                'acknowledgement_statement' => 'I, OKORO Babatunde Synthetic, confirm receipt of my passport in good order.',
                'handover_notes' => 'Handed over at DFU Release Counter.',
                'confirm_recipient_acknowledgement' => '1',
            ])
            ->assertRedirect();

        $receipt = ReleaseReceipt::where('release_request_id', $releaseRequest->id)->firstOrFail();
        $passport->refresh();

        $this->assertSame(PassportStatus::RELEASED, $passport->operational_status);
        $this->assertNull($passport->current_storage_location_id);
        $this->assertNull($passport->current_custodian_id);
        $this->assertNotNull($passport->released_at);
        $this->assertMatchesRegularExpression('/^RCT-\d{4}-\d{6}$/', $receipt->receipt_number);

        // STEP 22: Complete history remains permanently preserved and audit chain is 100% cryptographically intact
        $this->actingAs($this->officers['audit'])
            ->get(route('passports.show', $passport))
            ->assertOk()
            ->assertSee($passport->tracking_number)
            ->assertSee($receipt->receipt_number);

        $this->actingAs($this->officers['audit'])
            ->get(route('releases.receipt', $receipt))
            ->assertOk()
            ->assertSee($receipt->receipt_number);

        $chainCheck = app(AuditService::class)->verifyChain();
        $this->assertTrue($chainCheck['valid'], $chainCheck['reason'] ?? 'Audit chain check failed');
        $this->assertGreaterThanOrEqual(15, $chainCheck['checked']);
        $this->assertGreaterThanOrEqual(4, $passport->custodyTransactions()->count());
        $this->assertGreaterThan(0, AuditLog::count());
    }
}
