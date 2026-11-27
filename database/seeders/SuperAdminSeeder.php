<?php

namespace Database\Seeders;

use App\Models\Formation;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class SuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        $formation = Formation::where('code', 'NIS-DFU-HQ')->first() ?? Formation::first();

        $superAdmin = User::firstOrCreate(
            ['service_number' => '35562'],
            [
                'name' => 'Super Administrator',
                'rank' => 'Deputy Comptroller of Immigration',
                'department' => 'Investigation & Compliance',
                'unit' => 'Document Fraud Unit',
                'formation_id' => $formation?->id,
                'email' => '35562@immigration.gov.ng',
                'password' => Hash::make('Admin@123'),
                'account_status' => 'active',
                'email_verified_at' => now(),
                'password_changed_at' => now(),
                'must_change_password' => true,
            ]
        );

        if (! $superAdmin->hasRole('Super Admin')) {
            $superAdmin->syncRoles(['Super Admin']);
        }
    }
}
