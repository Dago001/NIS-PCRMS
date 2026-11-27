<?php

namespace App\Console\Commands;

use App\Models\Formation;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class ProvisionAdminCommand extends Command
{
    protected $signature = 'nis:provision-admin
                            {--name= : Full name of the initial System Administrator}
                            {--email= : Official NIS email address}
                            {--service-number= : Officer NIS Service Number}
                            {--rank=Assistant Comptroller General : Officer rank}
                            {--password= : Strong password (prompted interactively if omitted)}';

    protected $description = 'Controlled first-time System Administrator provisioning (no default password)';

    public function handle(AuditService $audit): int
    {
        $name = $this->option('name') ?: $this->ask('Administrator Full Name');
        $email = $this->option('email') ?: $this->ask('Official NIS Email Address');
        $serviceNumber = $this->option('service-number') ?: $this->ask('NIS Service Number (e.g. NIS/DFU/0001)');
        $rank = (string) $this->option('rank');
        $password = $this->option('password') ?: $this->secret('Strong Password (min 12 chars, upper, lower, number, symbol)');

        if (! $this->option('password')) {
            $confirm = $this->secret('Confirm Password');
            if ($password !== $confirm) {
                $this->error('Password confirmation does not match.');
                return self::FAILURE;
            }
        }

        $validator = Validator::make([
            'name' => $name,
            'email' => $email,
            'service_number' => $serviceNumber,
            'password' => $password,
        ], [
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'unique:users,email'],
            'service_number' => ['required', 'string', 'max:50', 'unique:users,service_number'],
            'password' => ['required', Password::min(12)->mixedCase()->numbers()->symbols()],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $err) {
                $this->error($err);
            }
            return self::FAILURE;
        }

        $formation = Formation::where('code', 'NIS-DFU-HQ')->first() ?? Formation::first();

        $admin = User::create([
            'name' => $name,
            'service_number' => strtoupper(trim($serviceNumber)),
            'rank' => $rank,
            'department' => 'Investigation & Compliance',
            'unit' => 'Document Fraud Unit',
            'formation_id' => $formation?->id,
            'email' => strtolower(trim($email)),
            'password' => Hash::make($password),
            'account_status' => 'active',
            'email_verified_at' => now(),
            'password_changed_at' => now(),
            'must_change_password' => false,
        ]);

        $admin->assignRole('System Administrator');

        $audit->log(
            category: 'system',
            action: 'initial_admin_provisioned',
            description: "Provisioned initial System Administrator {$admin->display_identity} via controlled CLI procedure.",
            auditable: $admin,
            newValues: ['service_number' => $admin->service_number, 'email' => $admin->email, 'role' => 'System Administrator']
        );

        $this->info("System Administrator provisioned successfully: {$admin->display_identity} ({$admin->email})");
        $this->warn('Remind the administrator to enrol Multi-Factor Authentication (MFA) upon first login.');

        return self::SUCCESS;
    }
}
