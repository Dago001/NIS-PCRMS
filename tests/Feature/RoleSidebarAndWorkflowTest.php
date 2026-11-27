<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\ReferenceDataSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\SyntheticDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RoleSidebarAndWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(ReferenceDataSeeder::class);
    }

    /**
     * Verifies for EVERY ONE of the 7 institutional roles that:
     * 1. Every single sidebar menu link AND mobile app bottom-tab link rendered for the role loads cleanly (200 OK).
     * 2. Every route outside that role's RBAC permissions is strictly blocked (403 Forbidden).
     */
    public function test_all_sidebar_and_mobile_menus_work_and_rbac_is_enforced_for_all_7_roles(): void
    {
        $roleExpectations = [
            'Super Admin' => [
                'allowed' => ['dashboard', 'passports.index', 'passports.create', 'passports.search', 'qr.scanner', 'storage.index', 'custody.index', 'investigations.index', 'releases.index', 'agencies.index', 'reports.index', 'audit.index', 'users.index', 'settings.index', 'notifications.index', 'mfa.setup', 'password.change'],
                'forbidden' => [],
            ],
            'System Administrator' => [
                'allowed' => ['dashboard', 'passports.index', 'passports.create', 'passports.search', 'qr.scanner', 'storage.index', 'custody.index', 'investigations.index', 'releases.index', 'agencies.index', 'reports.index', 'audit.index', 'users.index', 'settings.index', 'notifications.index', 'mfa.setup', 'password.change'],
                'forbidden' => [],
            ],
            'Unit Commander' => [
                'allowed' => ['dashboard', 'passports.index', 'passports.create', 'passports.search', 'qr.scanner', 'storage.index', 'custody.index', 'investigations.index', 'releases.index', 'agencies.index', 'reports.index', 'audit.index', 'users.index', 'notifications.index', 'mfa.setup', 'password.change'],
                'forbidden' => ['settings.index'],
            ],
            'Records Officer' => [
                'allowed' => ['dashboard', 'passports.index', 'passports.create', 'passports.search', 'qr.scanner', 'storage.index', 'custody.index', 'agencies.index', 'reports.index', 'notifications.index', 'mfa.setup', 'password.change'],
                'forbidden' => ['investigations.index', 'releases.index', 'audit.index', 'users.index', 'settings.index'],
            ],
            'Custody Officer' => [
                'allowed' => ['dashboard', 'passports.index', 'passports.search', 'qr.scanner', 'storage.index', 'custody.index', 'agencies.index', 'reports.index', 'notifications.index', 'mfa.setup', 'password.change'],
                'forbidden' => ['passports.create', 'investigations.index', 'releases.index', 'audit.index', 'users.index', 'settings.index'],
            ],
            'Investigating Officer' => [
                'allowed' => ['dashboard', 'passports.index', 'passports.search', 'qr.scanner', 'storage.index', 'custody.index', 'investigations.index', 'agencies.index', 'reports.index', 'notifications.index', 'mfa.setup', 'password.change'],
                'forbidden' => ['passports.create', 'releases.index', 'audit.index', 'users.index', 'settings.index'],
            ],
            'Release Officer' => [
                'allowed' => ['dashboard', 'passports.index', 'passports.search', 'qr.scanner', 'storage.index', 'custody.index', 'investigations.index', 'releases.index', 'agencies.index', 'reports.index', 'notifications.index', 'mfa.setup', 'password.change'],
                'forbidden' => ['passports.create', 'audit.index', 'users.index', 'settings.index'],
            ],
            'Audit Officer' => [
                'allowed' => ['dashboard', 'passports.index', 'passports.search', 'qr.scanner', 'storage.index', 'custody.index', 'investigations.index', 'releases.index', 'agencies.index', 'reports.index', 'audit.index', 'users.index', 'notifications.index', 'mfa.setup', 'password.change'],
                'forbidden' => ['passports.create', 'settings.index'],
            ],
        ];

        $idx = 1;
        foreach ($roleExpectations as $roleName => $spec) {
            $officer = User::create([
                'name' => "{$roleName} Test",
                'service_number' => (string) (50000 + $idx),
                'rank' => 'Superintendent of Immigration',
                'department' => 'Operations',
                'unit' => 'Document Fraud Unit',
                'email' => "role{$idx}@nis-test.local",
                'password' => Hash::make('RolePass1#'),
                'account_status' => 'active',
                'email_verified_at' => now(),
                'password_changed_at' => now(),
                'must_change_password' => false,
            ]);
            $officer->assignRole($roleName);
            $idx++;

            // 1. Load Dashboard and verify rendered sidebar & mobile tabbar contain ONLY authorised links
            $dashHtml = $this->actingAs($officer)
                ->get(route('dashboard'))
                ->assertOk()
                ->assertSee('nis-mobile-tabbar')
                ->assertSee('nis-logo.png')
                ->getContent();

            // Extract every href inside the sidebar and mobile bottom tab bar
            preg_match_all('/<a[^>]+href="([^"]+)"[^>]*class="[^"]*(?:nis-nav-link|nis-tabbar-item|nis-tabbar-fab)[^"]*"/i', $dashHtml, $m1);
            preg_match_all('/<a[^>]+class="[^"]*(?:nis-nav-link|nis-tabbar-item|nis-tabbar-fab)[^"]*"[^>]*href="([^"]+)"/i', $dashHtml, $m2);
            $navUrls = array_values(array_unique(array_merge($m1[1] ?? [], $m2[1] ?? [])));

            $this->assertNotEmpty($navUrls, "Sidebar & mobile nav links must render for role {$roleName}.");

            foreach ($navUrls as $url) {
                $this->actingAs($officer)
                    ->get($url)
                    ->assertOk();
            }

            // 2. Verify every expected permitted route returns 200 OK
            foreach ($spec['allowed'] as $routeName) {
                $this->actingAs($officer)
                    ->get(route($routeName))
                    ->assertOk();
            }

            // 3. Verify every forbidden route is strictly denied with 403 Forbidden
            foreach ($spec['forbidden'] as $routeName) {
                $this->actingAs($officer)
                    ->get(route($routeName))
                    ->assertForbidden();
            }
        }
    }

    public function test_super_admin_35562_is_provisioned_by_database_seeder_and_authenticates(): void
    {
        config(['nis.security.enforce_mfa' => true]);

        $this->seed(\Database\Seeders\SuperAdminSeeder::class);

        $superAdmin = User::where('service_number', '35562')->first();
        $this->assertNotNull($superAdmin);
        $this->assertTrue($superAdmin->hasRole('Super Admin'));
        $this->assertTrue($superAdmin->must_change_password);
        $this->assertTrue($superAdmin->can('settings.manage'));
        $this->assertTrue($superAdmin->can('users.manage'));

        // First-time sign-in with 35562 / Admin@123 redirects to mandatory password change
        $this->post(route('login.submit'), [
            'username' => '35562',
            'password' => 'Admin@123',
        ])->assertRedirect(route('password.change'));
    }

    public function test_synthetic_demo_seeder_provisions_valid_5_digit_officers_requiring_first_time_onboarding(): void
    {
        $this->seed(SyntheticDemoSeeder::class);

        $officers = User::all();
        $this->assertCount(7, $officers);

        foreach ($officers as $officer) {
            $this->assertMatchesRegularExpression('/^[0-9]{5}$/', $officer->service_number);
            $this->assertTrue($officer->must_change_password, "Officer {$officer->service_number} must require first-time password change.");
        }
    }
}
