<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Country;
use App\Models\DocumentAccessLog;
use App\Models\Passport;
use App\Models\PassportType;
use App\Models\RecoveryCategory;
use App\Models\StorageRoom;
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

    private function makeOfficer(
        string $role,
        string $svcNo,
        string $email,
        bool $mustChangePassword = false,
        bool $mfaEnabled = false,
        ?string $mfaSecret = null
    ): User {
        $u = User::create([
            'name' => "{$role} Officer",
            'service_number' => $svcNo,
            'rank' => 'Superintendent of Immigration',
            'department' => 'Investigation & Compliance',
            'unit' => 'Document Fraud Unit',
            'email' => $email,
            'password' => Hash::make('Valid1#'),
            'account_status' => 'active',
            'email_verified_at' => now(),
            'password_changed_at' => now(),
            'must_change_password' => $mustChangePassword,
            'mfa_enabled' => $mfaEnabled,
            'mfa_secret' => $mfaSecret,
            'mfa_confirmed_at' => $mfaEnabled ? now() : null,
        ]);
        $u->assignRole($role);

        return $u;
    }

    public function test_security_headers_and_branding_are_applied_to_auth_pages(): void
    {
        $response = $this->get(route('login'));
        $response->assertOk();
        $response->assertHeader('X-Frame-Options', 'DENY');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->assertHeader('Cross-Origin-Opener-Policy', 'same-origin');
        $response->assertHeader('Cross-Origin-Resource-Policy', 'same-origin');
        $this->assertNotEmpty($response->headers->get('Content-Security-Policy'));

        // Verify official logo, favicon, PWA manifest, and all 5 animated showcase images are rendered
        $response->assertSee('favicon.ico');
        $response->assertSee('manifest.webmanifest');
        $response->assertSee('nis-logo.png');
        $response->assertSee('nisPageLoader');
        $response->assertSee('nis-page-loader-logo');
        $response->assertSee('abuja-city-gate');
        $response->assertSee('nigeria-flags');
        $response->assertSee('abuja-skyline');
        $response->assertSee('lekki-ikoyi-bridge');
        $response->assertSee('heritage-fortress');
    }

    public function test_login_requires_strictly_5_digit_nis_number_and_locks_out_after_failed_attempts(): void
    {
        $officer = $this->makeOfficer('Records Officer', '20001', 'locktest@nis-test.local');

        // Email or non-5-digit usernames must be rejected at validation layer
        $this->post(route('login.submit'), [
            'username' => 'locktest@nis-test.local',
            'password' => 'Valid1#',
        ])->assertSessionHasErrors('username');

        $this->post(route('login.submit'), [
            'username' => '1234',
            'password' => 'Valid1#',
        ])->assertSessionHasErrors('username');

        $this->post(route('login.submit'), [
            'username' => '12A45',
            'password' => 'Valid1#',
        ])->assertSessionHasErrors('username');

        // 5 failed attempts with valid 5-digit NIS number lock account
        for ($i = 0; $i < 5; $i++) {
            $this->post(route('login.submit'), [
                'username' => '20001',
                'password' => 'WrongPass1#',
            ])->assertRedirect();
        }

        $officer->refresh();
        $this->assertTrue($officer->isLocked());
        $this->assertSame(5, $officer->failed_login_attempts);

        // Even with correct password, locked account cannot sign in
        $this->post(route('login.submit'), [
            'username' => '20001',
            'password' => 'Valid1#',
        ])->assertSessionHasErrors('username');

        $this->assertGuest();
    }

    public function test_first_time_login_enforces_password_change_then_google_authenticator_before_dashboard(): void
    {
        config(['nis.security.enforce_mfa' => true]);

        $officer = $this->makeOfficer(
            role: 'Records Officer',
            svcNo: '20101',
            email: 'firsttime@nis-test.local',
            mustChangePassword: true,
            mfaEnabled: false
        );

        // Step 1: First-time login redirects to Change Password page
        $this->post(route('login.submit'), [
            'username' => '20101',
            'password' => 'Valid1#',
        ])->assertRedirect(route('password.change'));

        // Cannot bypass to dashboard or API before password change & Google Authenticator
        $this->get(route('dashboard'))->assertRedirect(route('password.change'));
        $this->getJson('/api/v1/passports')->assertForbidden();

        // Change password page renders a single onboarding form on the guest showcase (NO dashboard sidebar)
        $changePasswordResponse = $this->get(route('password.change'));
        $changePasswordResponse
            ->assertOk()
            ->assertDontSee('nisSidebar')
            ->assertSee('nis-auth-showcase')
            ->assertSee('nis-logo.png')
            ->assertSee('abuja-city-gate')
            ->assertSee('heritage-fortress');
        $this->assertSame(
            1,
            substr_count($changePasswordResponse->getContent(), 'action="'.route('password.change.update').'"'),
            'Onboarding change-password page must render exactly one Change Password form.'
        );

        // Weak passwords (missing symbol, number, letter, or < 6 chars) must be rejected
        $this->post(route('password.change.update'), [
            'current_password' => 'Valid1#',
            'password' => 'abc123',
            'password_confirmation' => 'abc123',
        ])->assertSessionHasErrors('password');

        // Valid 6+ char password (letter + number + special char) completes Step 1 -> redirects to Google Authenticator setup
        $this->post(route('password.change.update'), [
            'current_password' => 'Valid1#',
            'password' => 'NewP9@x',
            'password_confirmation' => 'NewP9@x',
        ])->assertRedirect(route('mfa.setup'));

        $this->assertFalse($officer->fresh()->must_change_password);

        // Still blocked from dashboard until Google Authenticator is linked
        $this->get(route('dashboard'))->assertRedirect(route('mfa.setup'));

        // Step 2: Load Google Authenticator setup on clean guest onboarding layout (still NO dashboard sidebar)
        $mfaSetupResponse = $this->get(route('mfa.setup'));
        $mfaSetupResponse
            ->assertOk()
            ->assertDontSee('nisSidebar')
            ->assertSee('nis-auth-showcase')
            ->assertSee('Link Google Authenticator');
        $this->assertSame(
            1,
            substr_count($mfaSetupResponse->getContent(), 'action="'.route('mfa.enable').'"'),
            'Onboarding MFA setup page must render exactly one MFA enable form.'
        );
        $secret = session('mfa_pending_secret');
        $this->assertNotEmpty($secret);

        // Non-numeric TOTP code rejected
        $this->post(route('mfa.enable'), ['code' => '12AB56'])->assertSessionHasErrors('code');

        $totp = app(TotpService::class);
        $validCode = $totp->generateCodeForSlice($secret, (int) floor(time() / 30));

        $this->post(route('mfa.enable'), ['code' => $validCode])
            ->assertRedirect(route('mfa.setup'));

        $officer->refresh();
        $this->assertTrue($officer->mfa_enabled);
        $this->assertNotEmpty($officer->mfa_recovery_codes);

        // Now officer has full access to dashboard and in-app change-password (still single form)
        $this->get(route('dashboard'))->assertOk()->assertSee('nisSidebar')->assertSee('nisPageLoader');
        $inAppChangePwd = $this->get(route('password.change'))->assertOk()->assertSee('nisSidebar');
        $this->assertSame(
            1,
            substr_count($inAppChangePwd->getContent(), 'action="'.route('password.change.update').'"'),
            'In-app change-password page must render exactly one Change Password form.'
        );
    }

    public function test_returning_user_logs_in_with_nis_number_password_then_google_authenticator_only(): void
    {
        config(['nis.security.enforce_mfa' => true]);

        $totp = app(TotpService::class);
        $secret = $totp->generateSecret();

        $officer = $this->makeOfficer(
            role: 'Custody Officer',
            svcNo: '20102',
            email: 'returning@nis-test.local',
            mustChangePassword: false,
            mfaEnabled: true,
            mfaSecret: $secret
        );

        // Returning user logs in -> goes directly to Google Authenticator challenge (NOT change password)
        $this->post(route('login.submit'), [
            'username' => '20102',
            'password' => 'Valid1#',
        ])->assertRedirect(route('mfa.challenge'));

        // Blocked from dashboard until 6-digit code is verified
        $this->get(route('dashboard'))->assertRedirect(route('mfa.challenge'));

        $validCode = $totp->generateCodeForSlice($secret, (int) floor(time() / 30));

        $this->post(route('mfa.verify'), ['code' => $validCode])
            ->assertRedirect(route('dashboard'));

        $this->get(route('dashboard'))->assertOk();
    }

    public function test_waf_blocks_sql_injection_xss_and_path_traversal_and_logs_to_audit_trail(): void
    {
        $admin = $this->makeOfficer('System Administrator', '20103', 'waf@nis-test.local');

        // 1. SQL Injection probes on search & API endpoints must be blocked with 403
        $this->actingAs($admin)
            ->get(route('passports.search', ['q' => "' OR 1=1 --"]))
            ->assertForbidden();

        $this->actingAs($admin)
            ->get(route('passports.search', ['q' => 'UNION ALL SELECT password FROM users']))
            ->assertForbidden();

        $this->actingAs($admin)
            ->getJson('/api/v1/passports?q=1%3B%20DROP%20TABLE%20passports')
            ->assertForbidden();

        $this->actingAs($admin)
            ->get(route('passports.search', ['q' => 'SLEEP(5)']))
            ->assertForbidden();

        // 2. XSS script & event handler probes blocked
        $this->actingAs($admin)
            ->get(route('passports.search', ['q' => '<script>alert(1)</script>']))
            ->assertForbidden();

        // 3. Path traversal probe blocked
        $this->actingAs($admin)
            ->get(route('passports.search', ['q' => '../../etc/passwd']))
            ->assertForbidden();

        // 4. Legitimate officer search with apostrophe (e.g. O'CONNOR) is NOT falsely blocked
        $this->actingAs($admin)
            ->get(route('passports.search', ['q' => "O'CONNOR"]))
            ->assertOk();

        // All blocked intrusion attempts are recorded in the immutable audit ledger
        $this->assertGreaterThanOrEqual(6, AuditLog::where('category', 'security')->where('action', 'intrusion_attempt_blocked')->count());
    }

    public function test_strict_numeric_validation_across_application_modules(): void
    {
        $admin = $this->makeOfficer('System Administrator', '20104', 'numval@nis-test.local');

        // 1. User creation rejects non-5-digit service number and weak password
        $this->actingAs($admin)
            ->post(route('users.store'), [
                'name' => 'Bad Officer',
                'service_number' => 'NIS/999',
                'rank' => 'SI',
                'department' => 'Compliance',
                'unit' => 'DFU',
                'email' => 'bad@nis-test.local',
                'role' => 'Records Officer',
                'password' => 'simple',
                'password_confirmation' => 'simple',
            ])
            ->assertSessionHasErrors(['service_number', 'password']);

        // 2. System Settings rejects non-numeric input for integer settings
        $this->actingAs($admin)
            ->put(route('settings.update'), [
                'settings' => [
                    'max_login_attempts' => 'five',
                    'password_min_length' => '2',
                ],
            ])
            ->assertSessionHasErrors(['settings.max_login_attempts', 'settings.password_min_length']);

        // 3. Storage capacity & reconciliation count reject non-numeric values
        $room = StorageRoom::firstOrFail();
        $this->actingAs($admin)
            ->post(route('storage.reconcile'), [
                'storage_room_id' => $room->id,
                'verified_count' => 'ten',
            ])
            ->assertSessionHasErrors(['verified_count']);

        // 4. Foreign agency rejects alphabetic phone number
        $ng = Country::where('iso2', 'NG')->firstOrFail();
        $this->actingAs($admin)
            ->post(route('agencies.store'), [
                'code' => 'TEST-AG',
                'name' => 'Test Agency',
                'agency_type' => 'Border Force',
                'country_id' => $ng->id,
                'contact_phone' => 'call-me-now',
            ])
            ->assertSessionHasErrors(['contact_phone']);
    }

    public function test_rbac_blocks_privilege_escalation_across_roles(): void
    {
        $records = $this->makeOfficer('Records Officer', '20002', 'rec@nis-test.local');
        $audit = $this->makeOfficer('Audit Officer', '20003', 'aud@nis-test.local');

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
        $commander = $this->makeOfficer('Unit Commander', '20004', 'cmd@nis-test.local');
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
        $officer = $this->makeOfficer('System Administrator', '20005', 'mfa@nis-test.local');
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
        $records = $this->makeOfficer('Records Officer', '20006', 'docrec@nis-test.local');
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

        // 4. Valid JPEG and PNG raster images are safely decoded, re-encoded (EXIF stripped), and stored encrypted
        $validJpg = UploadedFile::fake()->image('biodata.jpg', 400, 300);
        $this->actingAs($records)
            ->post(route('passports.documents.upload', $passport), [
                'document_type' => 'biodata_page',
                'title' => 'Biodata JPEG Scan',
                'document_file' => $validJpg,
            ])
            ->assertSessionHasNoErrors();

        $validPng = UploadedFile::fake()->image('endorsement.png', 320, 240);
        $this->actingAs($records)
            ->post(route('passports.documents.upload', $passport), [
                'document_type' => 'passport_photo',
                'title' => 'Passport Photo PNG',
                'document_file' => $validPng,
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame(3, $passport->documents()->count());
    }

    public function test_audit_log_immutability_at_application_and_mysql_trigger_levels(): void
    {
        $officer = $this->makeOfficer('Audit Officer', '20007', 'imm@nis-test.local');
        $audit = app(AuditService::class);
        $log = $audit->log('system', 'test_event', 'Testing immutability', actor: $officer);

        // 1. Eloquent application-layer guard blocks update
        $this->expectException(RuntimeException::class);
        $log->update(['description' => 'Tampered']);
    }

    public function test_mysql_trigger_blocks_direct_sql_update_and_delete_on_audit_logs(): void
    {
        $officer = $this->makeOfficer('Audit Officer', '20008', 'trig@nis-test.local');
        $audit = app(AuditService::class);
        $log = $audit->log('system', 'trigger_test', 'Testing DB trigger', actor: $officer);

        $updateBlocked = false;
        try {
            DB::table('audit_logs')->where('id', $log->id)->update(['description' => 'SQL Tamper']);
        } catch (\Throwable $e) {
            $updateBlocked = str_contains($e->getMessage(), 'immutable');
        }
        $this->assertTrue($updateBlocked, 'Database BEFORE UPDATE trigger must block direct SQL modification of audit_logs.');

        $deleteBlocked = false;
        try {
            DB::table('audit_logs')->where('id', $log->id)->delete();
        } catch (\Throwable $e) {
            $deleteBlocked = str_contains($e->getMessage(), 'append-only');
        }
        $this->assertTrue($deleteBlocked, 'Database BEFORE DELETE trigger must block direct SQL deletion of audit_logs.');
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
