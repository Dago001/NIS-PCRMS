<?php

namespace App\Console\Commands;

use App\Models\CustodyAssignment;
use App\Services\NotificationService;
use Illuminate\Console\Command;

class CheckOverdueReturnsCommand extends Command
{
    protected $signature = 'custody:check-overdue';

    protected $description = 'Detect overdue temporarily issued passports and notify responsible custodians and commanders';

    public function handle(NotificationService $notifications): int
    {
        $overdue = CustodyAssignment::query()
            ->with(['passport', 'custodian'])
            ->where('is_active', true)
            ->whereNotNull('expected_return_at')
            ->where('expected_return_at', '<', now())
            ->get();

        foreach ($overdue as $assignment) {
            if ($assignment->custodian) {
                $notifications->notifyUser(
                    recipient: $assignment->custodian,
                    title: "Overdue Passport Return ({$assignment->passport->tracking_number})",
                    message: "Passport {$assignment->passport->tracking_number} was due for return on {$assignment->expected_return_at->format('d M Y H:i')}. Return to Document Fraud Unit storage immediately.",
                    category: 'custody',
                    severity: 'danger',
                    actionUrl: route('passports.show', $assignment->passport)
                );
            }

            $notifications->notifyRoles(
                roleNames: ['Unit Commander', 'Custody Officer'],
                title: "Overdue Return Alert: {$assignment->passport->tracking_number}",
                message: "Passport {$assignment->passport->tracking_number} held by {$assignment->custodian?->display_identity} is overdue since {$assignment->expected_return_at->format('d M Y')}.",
                category: 'custody',
                severity: 'danger',
                actionUrl: route('passports.show', $assignment->passport)
            );
        }

        $this->info("Processed {$overdue->count()} overdue custody return(s).");

        return self::SUCCESS;
    }
}
