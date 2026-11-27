<?php

namespace App\Services;

use App\Enums\PassportStatus;
use App\Models\AuditLog;
use App\Models\CustodyAssignment;
use App\Models\Passport;
use App\Models\ReleaseRequest;
use App\Models\StorageRoom;
use App\Models\TransferRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class DashboardAnalyticsService
{
    /**
     * Gather 100% live database metrics for the Management Dashboard.
     */
    public function getDashboardData(): array
    {
        $ttl = (int) config('nis.workflows.dashboard_cache_ttl', 60);

        $stats = Cache::remember('nis_dashboard_stats', $ttl, function () {
            $statusCounts = Passport::query()
                ->select('operational_status', DB::raw('COUNT(*) as total'))
                ->groupBy('operational_status')
                ->pluck('total', 'operational_status')
                ->toArray();

            $totalRegistered = Passport::where('is_draft', false)->count();
            $inCustodyStatuses = [
                PassportStatus::RECEIVED->value,
                PassportStatus::AWAITING_REGISTRATION->value,
                PassportStatus::REGISTERED->value,
                PassportStatus::IN_STORAGE->value,
                PassportStatus::TEMPORARILY_ISSUED->value,
                PassportStatus::UNDER_INVESTIGATION->value,
                PassportStatus::AWAITING_VERIFICATION->value,
                PassportStatus::AWAITING_RELEASE_APPROVAL->value,
                PassportStatus::APPROVED_FOR_RELEASE->value,
                PassportStatus::UNDER_LEGAL_HOLD->value,
                PassportStatus::UNDER_INVESTIGATIVE_HOLD->value,
            ];

            $totalInCustody = Passport::whereIn('operational_status', $inCustodyStatuses)->count();
            $newlyReceived = Passport::where('created_at', '>=', now()->subDays(7))->count();

            // Recovery trends by country (top 8)
            $recoveryByCountry = DB::table('recovery_records')
                ->join('countries', 'recovery_records.recovery_country_id', '=', 'countries.id')
                ->select('countries.name as label', DB::raw('COUNT(*) as total'))
                ->groupBy('countries.id', 'countries.name')
                ->orderByDesc('total')
                ->limit(8)
                ->get()
                ->map(fn ($r) => ['label' => $r->label, 'total' => (int) $r->total])
                ->all();

            // Passport distribution by holder nationality (top 8)
            $byNationality = DB::table('passports')
                ->join('passport_holders', 'passports.passport_holder_id', '=', 'passport_holders.id')
                ->join('countries', 'passport_holders.nationality_country_id', '=', 'countries.id')
                ->select(DB::raw('COALESCE(countries.nationality, countries.name) as label'), DB::raw('COUNT(*) as total'))
                ->groupBy('countries.id', 'countries.nationality', 'countries.name')
                ->orderByDesc('total')
                ->limit(8)
                ->get()
                ->map(fn ($r) => ['label' => $r->label, 'total' => (int) $r->total])
                ->all();

            // Monthly registration vs release trends (last 6 months)
            $months = [];
            for ($i = 5; $i >= 0; $i--) {
                $dt = now()->subMonths($i);
                $start = $dt->copy()->startOfMonth();
                $end = $dt->copy()->endOfMonth();
                $months[] = [
                    'month' => $dt->format('M Y'),
                    'registered' => Passport::whereBetween('created_at', [$start, $end])->count(),
                    'released' => Passport::whereNotNull('released_at')->whereBetween('released_at', [$start, $end])->count(),
                ];
            }

            // Storage room inventory & occupancy
            $storageRooms = StorageRoom::query()
                ->withCount(['activeLocations as occupied_count'])
                ->where('is_active', true)
                ->orderBy('code')
                ->get()
                ->map(fn (StorageRoom $room) => [
                    'id' => $room->id,
                    'code' => $room->code,
                    'name' => $room->name,
                    'capacity' => (int) $room->capacity,
                    'occupied' => (int) $room->occupied_count,
                    'utilization' => $room->capacity > 0 ? round(($room->occupied_count / $room->capacity) * 100, 1) : 0,
                ])
                ->all();

            return [
                'kpis' => [
                    'total_registered' => $totalRegistered,
                    'total_in_custody' => $totalInCustody,
                    'newly_received' => $newlyReceived,
                    'awaiting_registration' => (int) ($statusCounts[PassportStatus::AWAITING_REGISTRATION->value] ?? 0),
                    'in_storage' => (int) ($statusCounts[PassportStatus::IN_STORAGE->value] ?? 0),
                    'under_investigation' => (int) ($statusCounts[PassportStatus::UNDER_INVESTIGATION->value] ?? 0),
                    'temporarily_issued' => (int) ($statusCounts[PassportStatus::TEMPORARILY_ISSUED->value] ?? 0),
                    'awaiting_release_approval' => (int) ($statusCounts[PassportStatus::AWAITING_RELEASE_APPROVAL->value] ?? 0),
                    'approved_for_release' => (int) ($statusCounts[PassportStatus::APPROVED_FOR_RELEASE->value] ?? 0),
                    'released' => (int) ($statusCounts[PassportStatus::RELEASED->value] ?? 0),
                    'transferred' => (int) ($statusCounts[PassportStatus::TRANSFERRED->value] ?? 0),
                    'under_legal_hold' => Passport::where('has_legal_hold', true)->orWhere('has_investigative_hold', true)->count(),
                ],
                'charts' => [
                    'recovery_by_country' => $recoveryByCountry,
                    'by_nationality' => $byNationality,
                    'monthly_trends' => $months,
                ],
                'storage_inventory' => $storageRooms,
            ];
        });

        // Real-time operational queues (uncached so actions reflect immediately)
        $pendingReleaseApprovals = ReleaseRequest::query()
            ->with(['passport.holder', 'requester'])
            ->where('status', 'pending_approval')
            ->latest()
            ->limit(6)
            ->get();

        $pendingTransferApprovals = TransferRequest::query()
            ->with(['passport', 'fromOfficer', 'toOfficer'])
            ->whereIn('status', ['pending_approval', 'pending_acknowledgement'])
            ->latest()
            ->limit(6)
            ->get();

        $overdueReturns = CustodyAssignment::query()
            ->with(['passport.holder', 'custodian'])
            ->where('is_active', true)
            ->whereNotNull('expected_return_at')
            ->where('expected_return_at', '<', now())
            ->orderBy('expected_return_at')
            ->limit(8)
            ->get();

        $recentActivities = AuditLog::query()
            ->latest('sequence_number')
            ->limit(10)
            ->get();

        return array_merge($stats, [
            'pending_release_approvals' => $pendingReleaseApprovals,
            'pending_transfer_approvals' => $pendingTransferApprovals,
            'overdue_returns' => $overdueReturns,
            'recent_activities' => $recentActivities,
        ]);
    }
}
