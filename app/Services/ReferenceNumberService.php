<?php

namespace App\Services;

use App\Models\CustodyTransaction;
use App\Models\InvestigationCase;
use App\Models\Passport;
use App\Models\ReleaseReceipt;
use App\Models\ReleaseRequest;
use App\Models\StorageReconciliation;
use App\Models\TransferRequest;
use Illuminate\Support\Facades\DB;

class ReferenceNumberService
{
    public function nextPassportTrackingNumber(): string
    {
        $prefix = config('nis.organization.tracking_prefix', 'DFU');
        $year = now()->format('Y');

        return $this->generateSequential(Passport::class, 'tracking_number', "{$prefix}-{$year}-", 6);
    }

    public function nextTransactionReference(): string
    {
        return $this->generateSequential(CustodyTransaction::class, 'transaction_ref', 'TXN-'.now()->format('Y').'-', 6);
    }

    public function nextTransferReference(): string
    {
        return $this->generateSequential(TransferRequest::class, 'request_ref', 'TRF-'.now()->format('Y').'-', 5);
    }

    public function nextInvestigationReference(): string
    {
        return $this->generateSequential(InvestigationCase::class, 'case_reference', 'INV-'.now()->format('Y').'-', 4);
    }

    public function nextReleaseReference(): string
    {
        return $this->generateSequential(ReleaseRequest::class, 'request_ref', 'REL-'.now()->format('Y').'-', 5);
    }

    public function nextReceiptNumber(): string
    {
        return $this->generateSequential(ReleaseReceipt::class, 'receipt_number', 'RCT-'.now()->format('Y').'-', 6);
    }

    public function nextReconciliationReference(): string
    {
        return $this->generateSequential(StorageReconciliation::class, 'reconciliation_ref', 'REC-'.now()->format('Y').'-', 4);
    }

    /**
     * @param  class-string<\Illuminate\Database\Eloquent\Model>  $modelClass
     */
    private function generateSequential(string $modelClass, string $column, string $prefix, int $pad): string
    {
        return DB::transaction(function () use ($modelClass, $column, $prefix, $pad) {
            $latest = $modelClass::query()
                ->where($column, 'like', $prefix.'%')
                ->orderByDesc($column)
                ->lockForUpdate()
                ->value($column);

            $nextSeq = 1;
            if ($latest) {
                $suffix = substr((string) $latest, strlen($prefix));
                $nextSeq = ((int) $suffix) + 1;
            }

            return $prefix.str_pad((string) $nextSeq, $pad, '0', STR_PAD_LEFT);
        });
    }
}
