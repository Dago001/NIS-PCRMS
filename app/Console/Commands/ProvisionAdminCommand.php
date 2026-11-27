<?php

namespace App\Console\Commands;

use App\Models\Formation;
use App\Models\User;
use App\Services\AuditService;
use App\Support\NisValidation;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class ProvisionAdminCommand extends Command
{
    protected $signature = 'nis:provision-admin
                            {--name= : Full name of the initial System Administrator}
                            {--email= : Official NIS email address}
                            {--service-number= : Officer 5-digit NIS Service Number (0-9)}
                            {--rank=Assistant Comptroller General : Officer rank}
                            {--password= : Initial password (min 6 chars: letter, number, special char)}';

    protected $description = 'Controlled first-time System Administrator provisioning (no default password)';

    public function handle(AuditService $audit): int
    {
        $name = $this->option('name') ?: $this->ask('Administrator Full Name');
        $email = $this->option('email') ?: $this->ask('Official NIS Email Address');
        $serviceNumber = $this->option('service-number') ?: $this->ask('5-Digit NIS Service Number (e.g. 10001)');
        $rank = (string) $this->option('rank');
        $password = $this->option('password') ?: $this->secret('Initial Password (min 6 chars: letter, number, special character)');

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
            'service_number' => trim((string) $serviceNumber),
            'password' => $password,
        ], [
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'unique:users,email'],
            'service_number' => NisValidation::nisNumberRules(required: true, unique: true),
            'password' => NisValidation::passwordRules(confirmed: false),
        ], NisValidation::messages());

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $err) {
                $this->error($err);
            }
            return self::FAILURE;
        }

        $formation = Formation::where('code', 'NIS-DFU-HQ')->first() ?? Formation::first();

        $admin = User::create([
            'name' => trim((string) $name),
            'service_number' => trim((string) $serviceNumber),
            'rank' => $rank,
            'department' => 'Investigation & Compliance',
            'unit' => 'Document Fraud Unit',
            'formation_id' => $formation?->id,
            'email' => strtolower(trim((string) $email)),
            'password' => Hash::make((string) $password),
            'account_status' => 'active',
            'email_verified_at' => now(),
            'password_changed_at' => now(),
            'must_change_password' => true,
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
        $this->warn('First-time login requires changing the initial password and enrolling Google Authenticator.');

        return self::SUCCESS;
    }
}
