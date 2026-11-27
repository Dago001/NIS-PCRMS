<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Country;
use App\Models\DocumentAccessLog;
use App\Models\Passport;
use App\Models\PassportType;
use App\Models\RecoveryCategory;
use App\Models\ReleaseRequest;
use App\Models\User;
use App\Services\AuditService;
use App\Services\PassportRegistrationService;
use App\Services\ReleaseService;
use App\Services\TotpService;
use Database\Seeders\ReferenceDataSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class SecurityAndAccessControlTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(ReferenceDataSeeder::class);
        Storage::fake('private_documents');
    }

    private function makeOfficer(string $role, string $svcNo, string $email): User
    {
        $u = User::create([
            'name' => "{$role} Officer",
            'service_number' => $svcNo,
            'rank' => 'Superintendent of Immigration',
            'department' => 'Investigation & Compliance',
            'unit' => 'Document Fraud Unit',
            'email' => $email,
            'password' => Hash::make('ValidPass#2026!'),
            'account_status' => 'active',
            'email_verified_at' => now(),
            'password_changed_at' => now(),
        ]);
        $u->assignRole($role);

        return $u;
    }

    public function test_security_headers_are_applied_to_responses(): void
    {
        $response = $this->get(route('login'));
        $response->assertOk();
        $response->assertHeader('X-Frame-Options', 'DENY');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $this->assertNotEmpty($response->headers->get('Content-Security-Policy'));
    }

    public function test_account_locks_out_after_configured_failed_login_attempts(): void
    {
        $officer = $this->makeOfficer('Records Officer', 'NIS/SEC/001', 'locktest@nis-test.local');

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('login.submit'), [
                'identifier' => 'locktest@nis-test.local',
                'password' => 'WrongPassword123!',
            ])->assertRedirect();
        }

        $officer->refresh();
        $this->assertTrue($officer->isLocked());
        $this->assertSame(5, $officer->failed_login_attempts);

        // Even with correct password, locked account cannot sign in
        $this->post(route('login.submit'), [
            'identifier' => 'locktest@nis-test.local',
            'password' => 'ValidPass#2026!',
        ])->assertSessionHasErrors('identifier');

        $this->assertGuest();
    }

    public function test_rbac_blocks_privilege_escalation_across_roles(): void
    {
        $records = $this->makeOfficer('Records Officer', 'NIS/SEC/002', 'rec@nis-test.local');
        $audit = $this->makeOfficer('Audit Officer', 'NIS/SEC/003', 'aud@nis-test.local');

        // Records Officer cannot access User Management, Settings, or Audit Trail
        $this->actingAs($records)->get(route('users.index'))->assertForbidden();
        $this->actingAs($records)->get(route('settings.index'))->assertForbidden();
        $this->actingAs($records)->get(route('audit.index'))->assertForbidden();

        // Audit Officer cannot register passports or modify users
        $this->actingAs($audit)->get(route('passports.create'))->assertForbidden();
        $this->actingAs($audit)->post(route('users.store'), [])->assertForbidden();
    }

    public function test_separation_of_duties_prevents_self_approval_of_release_request(): void
    {
        $commander = $this->makeOfficer('Unit Commander', 'NIS/SEC/004', 'cmd@nis-test.local');
        $passport = $this->registerSamplePassport($commander, 'SYN7771001');
        app(\App\Services\StorageService::class)->assignToEnvelope(
            $passport,
            \App\Models\StorageEnvelope::firstOrFail(),
            $commander,
            'Vault intake before release test'
        );

        $releaseService = app(ReleaseService::class);
        $relReq = $releaseService->createReleaseRequest($passport, [
            'claimant_full_name' => 'Self Approval Claimant',
            'claimant_relationship' => 'holder',
            'claimant_id_type' => 'NIN',
            'claimant_id_number' => 'NIN555666777',
            'entitlement_basis' => 'Test entitlement',
        ], $commander);

        $releaseService->recordVerification($relReq, [
            'identity_verified' => true,
            'entitlement_verified' => true,
        ], $commander);

        // Attempting to approve own release request must be rejected!
        $this->actingAs($commander)
            ->post(route('releases.approve', $relReq), [
                'decision' => 'approved',
                'remarks' => 'Attempting self approval',
            ])
            ->assertSessionHasErrors('approval');

        $this->assertSame('pending_approval', $relReq->fresh()->status);
    }

    public function test_totp_mfa_enrolment_and_challenge_enforcement(): void
    {
        $officer = $this->makeOfficer('System Administrator', 'NIS/SEC/005', 'mfa@nis-test.local');
        $totp = app(TotpService::class);

        $this->actingAs($officer)->get(route('mfa.setup'))->assertOk();
        $secret = session('mfa_pending_secret');
        $this->assertNotEmpty($secret);

        $validCode = $totp->generateCodeForSlice($secret, (int) floor(time() / 30));

        $this->actingAs($officer)
            ->post(route('mfa.enable'), ['code' => $validCode])
            ->assertRedirect(route('mfa.setup'));

        $officer->refresh();
        $this->assertTrue($officer->mfa_enabled);
        $this->assertNotEmpty($officer->mfa_recovery_codes);

        // Simulate fresh login where mfa_verified is false -> redirected to MFA challenge
        $this->actingAs($officer)
            ->withSession(['mfa_verified' => false])
            ->get(route('dashboard'))
            ->assertRedirect(route('mfa.challenge'));

        // Verify with valid TOTP grants access
        $this->actingAs($officer)
            ->withSession(['mfa_verified' => false])
            ->post(route('mfa.verify'), ['code' => $validCode])
            ->assertRedirect(route('dashboard'));
    }

    public function test_private_document_encryption_mime_validation_and_access_logging(): void
    {
        $records = $this->makeOfficer('Records Officer', 'NIS/SEC/006', 'docrec@nis-test.local');
        $passport = $this->registerSamplePassport($records, 'SYN7771002');

        // 1. Spoofed PHP script masquerading as .pdf must be rejected by MIME / magic bytes
        $spoofed = UploadedFile::fake()->createWithContent('evil.pdf', '<?php system($_GET["c"]); ?>');
        $this->actingAs($records)
            ->post(route('passports.documents.upload', $passport), [
                'document_type' => 'police_report',
                'title' => 'Malicious File',
                'document_file' => $spoofed,
            ])
            ->assertSessionHasErrors('document_file');

        // 2. Valid PDF is encrypted at rest (raw content is NOT plaintext on disk)
        $validPdf = UploadedFile::fake()->createWithContent(
            'report.pdf',
            "%PDF-1.4\nSENSITIVE-SECRET-MARKER-9988\n%%EOF"
        );
        $this->actingAs($records)
            ->post(route('passports.documents.upload', $passport), [
                'document_type' => 'police_report',
                'title' => 'Valid Police Report',
                'document_file' => $validPdf,
            ])
            ->assertSessionHasNoErrors();

        $doc = $passport->documents()->firstOrFail();
        $storedOnDisk = Storage::disk('private_documents')->get($doc->storage_path);
        $this->assertStringNotContainsString('SENSITIVE-SECRET-MARKER-9988', $storedOnDisk);

        // 3. Authorised download streams decrypted content and logs access
        $download = $this->actingAs($records)
            ->get(route('passports.documents.download', [$passport, $doc]));
        $download->assertOk();
        $this->assertStringContainsString('SENSITIVE-SECRET-MARKER-9988', $download->streamedContent());
        $this->assertSame(1, DocumentAccessLog::where('document_id', $doc->id)->count());
    }

    public function test_audit_log_immutability_at_application_and_mysql_trigger_levels(): void
    {
        $officer = $this->makeOfficer('Audit Officer', 'NIS/SEC/007', 'imm@nis-test.local');
        $audit = app(AuditService::class);
        $log = $audit->log('system', 'test_event', 'Testing immutability', actor: $officer);

        // 1. Eloquent application-layer guard blocks update
        $this->expectException(RuntimeException::class);
        $log->update(['description' => 'Tampered']);
    }

    public function test_mysql_trigger_blocks_direct_sql_update_and_delete_on_audit_logs(): void
    {
        $officer = $this->makeOfficer('Audit Officer', 'NIS/SEC/008', 'trig@nis-test.local');
        $audit = app(AuditService::class);
        $log = $audit->log('system', 'trigger_test', 'Testing DB trigger', actor: $officer);

        $updateBlocked = false;
        try {
            DB::table('audit_logs')->where('id', $log->id)->update(['description' => 'SQL Tamper']);
        } catch (\Throwable $e) {
            $updateBlocked = str_contains($e->getMessage(), 'immutable');
        }
        $this->assertTrue($updateBlocked, 'MySQL BEFORE UPDATE trigger must block direct SQL modification of audit_logs.');

        $deleteBlocked = false;
        try {
            DB::table('audit_logs')->where('id', $log->id)->delete();
        } catch (\Throwable $e) {
            $deleteBlocked = str_contains($e->getMessage(), 'append-only');
        }
        $this->assertTrue($deleteBlocked, 'MySQL BEFORE DELETE trigger must block direct SQL deletion of audit_logs.');
    }

    private function registerSamplePassport(User $officer, string $number): Passport
    {
        $nigeria = Country::where('iso2', 'NG')->firstOrFail();
        $uk = Country::where('iso2', 'GB')->firstOrFail();
        $type = PassportType::where('code', 'NG-STD')->firstOrFail();
        $cat = RecoveryCategory::where('code', 'FOUND_ABROAD')->firstOrFail();

        return app(PassportRegistrationService::class)->register([
            'passport_number' => $number,
            'passport_type_id' => $type->id,
            'issuing_country_id' => $nigeria->id,
            'nationality_country_id' => $nigeria->id,
            'surname' => 'TESTHOLDER',
            'other_names' => 'Synthetic',
            'sex' => 'M',
            'recovery_category_id' => $cat->id,
            'recovery_country_id' => $uk->id,
            'date_received' => now()->toDateString(),
            'passport_condition' => 'Intact',
        ], [], $officer);
    }
}
