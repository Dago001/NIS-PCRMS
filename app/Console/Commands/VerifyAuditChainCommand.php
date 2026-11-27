<?php

namespace App\Console\Commands;

use App\Services\AuditService;
use Illuminate\Console\Command;

class VerifyAuditChainCommand extends Command
{
    protected $signature = 'audit:verify';

    protected $description = 'Verify the SHA-256 cryptographic hash chain integrity of the audit_logs ledger';

    public function handle(AuditService $audit): int
    {
        $result = $audit->verifyChain();

        if ($result['valid']) {
            $this->info("AUDIT CHAIN VALID: Verified {$result['checked']} immutable audit log record(s) with zero tampering.");
            return self::SUCCESS;
        }

        $this->error("AUDIT CHAIN INTEGRITY FAILURE at sequence #{$result['broken_sequence']}: {$result['reason']}");
        return self::FAILURE;
    }
}
