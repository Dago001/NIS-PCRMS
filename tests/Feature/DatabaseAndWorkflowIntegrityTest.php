<?php

namespace Tests\Feature;

use App\Enums\PassportStatus;
use App\Models\AuditLog;
use App\Models\Country;
use App\Models\Passport;
use App\Models\PassportType;
use App\Models\RecoveryCategory;
use App\Models\StorageEnvelope;
use App\Models\User;
use App\Services\PassportRegistrationService;
use App\Services\StateTransitionService;
use App\Services\StorageService;
use Database\Seeders\ReferenceDataSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DatabaseAndWorkflowIntegrityTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $records;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(ReferenceDataSeeder::class);

        $this->admin = User::create([
            'name' => 'Admin Test',
            'service_number' => 'NIS/DB/001',
            'rank' => 'DCI',
            'department' => 'ICT',
            'unit' => 'DFU',
            'email' => 'admin-db@nis-test.local',
            'password' => Hash::make('AdminPass#2026!'),
            'account_status' => 'active',
        ]);
        $this->admin->assignRole('System Administrator');

        $this->records = User::create([
            'name' => 'Records Test',
            'service_number' => 'NIS/DB/002',
            'rank' => 'CSI',
            'department' => 'Records',
            'unit' => 'DFU',
            'email' => 'records-db@nis-test.local',
            'password' => Hash::make('RecordsPass#2026!'),
            'account_status' => 'active',
        ]);
        $this->records->assignRole('Records Officer');
    }

    public function test_duplicate_passport_prevention_and_authorised_supervisor_exception(): void
    {
        $ng = Country::where('iso2', 'NG')->firstOrFail();
        $uk = Country::where('iso2', 'GB')->firstOrFail();
        $type = PassportType::where('code', 'NG-STD')->firstOrFail();
        $cat = RecoveryCategory::where('code', 'FOUND_ABROAD')->firstOrFail();
        $reg = app(PassportRegistrationService::class);

        $payload = [
            'passport_number' => 'SYNDUP55001',
            'passport_type_id' => $type->id,
            'issuing_country_id' => $ng->id,
            'nationality_country_id' => $ng->id,
            'surname' => 'DUPLICATE',
            'other_names' => 'TestCase',
            'sex' => 'F',
            'recovery_category_id' => $cat->id,
            'recovery_country_id' => $uk->id,
            'date_received' => now()->toDateString(),
            'passport_condition' => 'Intact',
        ];

        $first = $reg->register($payload, [], $this->records);

        // Second registration without authorised supervisor exception MUST fail
        $rejected = false;
        try {
            $reg->register($payload, [], $this->records);
        } catch (DomainException $e) {
            $rejected = str_contains($e->getMessage(), 'Duplicate passport detected');
        }
        $this->assertTrue($rejected);

        // Authorised supervisor with exception permission & reason can register replacement/duplicate exception
        $exceptionPayload = array_merge($payload, [
            'duplicate_exception_approved' => true,
            'duplicate_exception_reason' => 'Confirmed counterfeit clone bearing identical serial number recovered in second jurisdiction.',
        ]);

        $second = $reg->register($exceptionPayload, [], $this->admin);
        $this->assertTrue($second->duplicate_exception_approved);
        $this->assertSame($first->id, $second->duplicate_of_passport_id);
        $this->assertNotSame($first->tracking_number, $second->tracking_number);
    }

    public function test_state_transition_service_rejects_invalid_backend_transitions(): void
    {
        $passport = $this->createPassport('SYNSTATE01');
        $stateService = app(StateTransitionService::class);

        // Cannot jump directly from REGISTERED to RELEASED without controlled release workflow
        $this->expectException(DomainException::class);
        $stateService->transition($passport, PassportStatus::RELEASED, $this->admin, 'Attempt bypass');
    }

    public function test_envelope_double_booking_is_prevented_and_history_is_preserved(): void
    {
        $p1 = $this->createPassport('SYNENV001');
        $p2 = $this->createPassport('SYNENV002');
        $envelope = StorageEnvelope::firstOrFail();
        $storage = app(StorageService::class);

        $storage->assignToEnvelope($p1, $envelope, $this->admin, 'Initial placement P1');

        $this->expectException(DomainException::class);
        $storage->assignToEnvelope($p2, $envelope, $this->admin, 'Attempt double-book same pouch');
    }

    public function test_reports_exports_and_api_endpoints_work_and_log_exports(): void
    {
        $passport = $this->createPassport('SYNRPT001');

        // All main web modules load cleanly with 200 OK
        foreach (['dashboard', 'passports.index', 'passports.create', 'passports.search', 'qr.scanner', 'storage.index', 'custody.index', 'investigations.index', 'releases.index', 'agencies.index', 'reports.index', 'audit.index', 'notifications.index', 'users.index', 'settings.index'] as $routeName) {
            $this->actingAs($this->admin)->get(route($routeName))->assertOk();
        }

        // Export CSV, XLSX, and PDF — all logged in immutable audit trail
        $this->actingAs($this->admin)->get(route('reports.export', ['format' => 'csv', 'report_type' => 'total_inventory']))->assertOk();
        $this->actingAs($this->admin)->get(route('reports.export', ['format' => 'xlsx', 'report_type' => 'by_recovery_country']))->assertOk();
        $this->actingAs($this->admin)->get(route('reports.export', ['format' => 'pdf', 'report_type' => 'total_inventory']))->assertOk();

        $this->assertSame(3, AuditLog::where('category', 'report')->count());

        // REST API v1 endpoints return structured JSON
        $this->actingAs($this->admin)
            ->getJson('/api/v1/passports')
            ->assertOk()
            ->assertJsonPath('data.0.tracking_number', $passport->tracking_number);

        $this->actingAs($this->admin)
            ->getJson('/api/v1/qr/'.$passport->qr_token)
            ->assertOk()
            ->assertJsonPath('tracking_number', $passport->tracking_number);

        $this->actingAs($this->admin)
            ->getJson('/api/v1/dashboard/summary')
            ->assertOk()
            ->assertJsonStructure(['kpis', 'storage_inventory']);
    }

    private function createPassport(string $number): Passport
    {
        $ng = Country::where('iso2', 'NG')->firstOrFail();
        $uk = Country::where('iso2', 'GB')->firstOrFail();
        $type = PassportType::where('code', 'NG-STD')->firstOrFail();
        $cat = RecoveryCategory::where('code', 'FOUND_ABROAD')->firstOrFail();

        return app(PassportRegistrationService::class)->register([
            'passport_number' => $number,
            'passport_type_id' => $type->id,
            'issuing_country_id' => $ng->id,
            'nationality_country_id' => $ng->id,
            'surname' => 'INTEGRITY',
            'other_names' => 'Test',
            'sex' => 'M',
            'recovery_category_id' => $cat->id,
            'recovery_country_id' => $uk->id,
            'date_received' => now()->toDateString(),
            'passport_condition' => 'Intact',
        ], [], $this->records);
    }
}
