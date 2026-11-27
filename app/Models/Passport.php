<?php

namespace App\Models;

use App\Enums\PassportStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

class Passport extends Model
{
    protected $fillable = [
        'tracking_number',
        'qr_token',
        'passport_holder_id',
        'passport_number_encrypted',
        'passport_number_hash',
        'passport_number_masked',
        'unique_document_guard',
        'passport_type_id',
        'issuing_country_id',
        'date_of_issue',
        'expiry_date',
        'place_of_issue',
        'issuing_authority',
        'operational_status',
        'is_draft',
        'has_legal_hold',
        'has_investigative_hold',
        'current_custodian_id',
        'current_storage_location_id',
        'current_envelope_id',
        'date_received',
        'receiving_officer_id',
        'receiving_formation_id',
        'source_of_receipt',
        'transmitting_formation_id',
        'handing_over_officer_name',
        'handing_over_officer_rank',
        'handing_over_officer_service_no',
        'handover_reference',
        'passport_condition',
        'accompanying_documents_summary',
        'duplicate_exception_approved',
        'duplicate_exception_reason',
        'duplicate_exception_approved_by',
        'duplicate_of_passport_id',
        'registered_by',
        'registered_at',
        'released_at',
    ];

    protected $hidden = [
        'passport_number_encrypted',
        'passport_number_hash',
    ];

    protected function casts(): array
    {
        return [
            'passport_number_encrypted' => 'encrypted',
            'date_of_issue' => 'date',
            'expiry_date' => 'date',
            'date_received' => 'date',
            'operational_status' => PassportStatus::class,
            'is_draft' => 'boolean',
            'has_legal_hold' => 'boolean',
            'has_investigative_hold' => 'boolean',
            'duplicate_exception_approved' => 'boolean',
            'registered_at' => 'datetime',
            'released_at' => 'datetime',
        ];
    }

    public static function normalizeNumber(string $number): string
    {
        return strtoupper(preg_replace('/\s+/', '', trim($number)));
    }

    public static function hashNumber(string $number): string
    {
        return hash_hmac('sha256', static::normalizeNumber($number), (string) config('app.key'));
    }

    public static function maskNumber(string $number): string
    {
        $clean = static::normalizeNumber($number);
        $len = strlen($clean);
        if ($len <= 4) {
            return str_repeat('*', $len);
        }

        return substr($clean, 0, 2).str_repeat('*', max(2, $len - 4)).substr($clean, -2);
    }

    public static function buildUniqueGuard(int $issuingCountryId, int $passportTypeId, string $hash): string
    {
        return "{$issuingCountryId}:{$passportTypeId}:{$hash}";
    }

    public static function generateOpaqueQrToken(): string
    {
        return bin2hex(random_bytes(24)); // 48-char cryptographically random hex token - zero PII
    }

    public function hasAnyActiveHold(): bool
    {
        return $this->has_legal_hold || $this->has_investigative_hold;
    }

    public function holder(): BelongsTo
    {
        return $this->belongsTo(PassportHolder::class, 'passport_holder_id');
    }

    public function passportType(): BelongsTo
    {
        return $this->belongsTo(PassportType::class);
    }

    public function issuingCountry(): BelongsTo
    {
        return $this->belongsTo(Country::class, 'issuing_country_id');
    }

    public function recoveryRecord(): HasOne
    {
        return $this->hasOne(RecoveryRecord::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(PassportDocument::class)->latest('uploaded_at');
    }

    public function currentCustodian(): BelongsTo
    {
        return $this->belongsTo(User::class, 'current_custodian_id');
    }

    public function currentStorageLocation(): BelongsTo
    {
        return $this->belongsTo(StorageLocation::class, 'current_storage_location_id');
    }

    public function currentEnvelope(): BelongsTo
    {
        return $this->belongsTo(StorageEnvelope::class, 'current_envelope_id');
    }

    public function storageLocations(): HasMany
    {
        return $this->hasMany(StorageLocation::class)->latest('assigned_at');
    }

    public function custodyAssignments(): HasMany
    {
        return $this->hasMany(CustodyAssignment::class)->latest('assigned_at');
    }

    public function activeCustodyAssignment(): HasOne
    {
        return $this->hasOne(CustodyAssignment::class)->where('is_active', true);
    }

    public function custodyTransactions(): HasMany
    {
        return $this->hasMany(CustodyTransaction::class)->latest('transaction_at');
    }

    public function transferRequests(): HasMany
    {
        return $this->hasMany(TransferRequest::class)->latest();
    }

    public function investigationCases(): BelongsToMany
    {
        return $this->belongsToMany(InvestigationCase::class, 'investigation_passports')
            ->withPivot([
                'id', 'role_in_case', 'hold_type', 'hold_active',
                'hold_imposed_by', 'hold_imposed_at', 'hold_reason',
                'hold_lifted_by', 'hold_lift_approved_by', 'hold_lifted_at', 'hold_lift_reason',
                'linked_by', 'linked_at',
            ])
            ->withTimestamps();
    }

    public function investigationLinks(): HasMany
    {
        return $this->hasMany(InvestigationPassport::class);
    }

    public function releaseRequests(): HasMany
    {
        return $this->hasMany(ReleaseRequest::class)->latest();
    }

    public function releaseReceipts(): HasMany
    {
        return $this->hasMany(ReleaseReceipt::class)->latest('issued_at');
    }

    public function receivingOfficer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'receiving_officer_id');
    }

    public function receivingFormation(): BelongsTo
    {
        return $this->belongsTo(Formation::class, 'receiving_formation_id');
    }

    public function transmittingFormation(): BelongsTo
    {
        return $this->belongsTo(Formation::class, 'transmitting_formation_id');
    }

    public function registrar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'registered_by');
    }

    public function duplicateApprover(): BelongsTo
    {
        return $this->belongsTo(User::class, 'duplicate_exception_approved_by');
    }

    public function duplicateOf(): BelongsTo
    {
        return $this->belongsTo(Passport::class, 'duplicate_of_passport_id');
    }
}
