<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Passport;
use App\Services\AuditService;
use App\Services\DashboardAnalyticsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * @group Passport Custody & Records API (v1)
 *
 * Authenticated internal RESTful API endpoints for NIS-PCRMS integrations and mobile QR lookup.
 */
class PassportApiController extends Controller
{
    public function __construct(
        private readonly AuditService $audit,
        private readonly DashboardAnalyticsService $analytics
    ) {}

    /**
     * Search Passports
     *
     * Server-side paginated search returning masked passport summaries authorised for the signed-in officer.
     *
     * @queryParam q string Search by tracking number, holder name, passport number, or case ref. Example: DFU-2026-000001
     * @queryParam status string Filter by operational status. Example: in_storage
     */
    public function index(Request $request): JsonResponse
    {
        abort_unless($request->user()?->can('passports.view'), 403);

        $query = Passport::query()
            ->with(['holder.nationality', 'issuingCountry', 'passportType', 'currentStorageLocation', 'currentCustodian']);

        if ($search = trim((string) $request->input('q'))) {
            $hash = Passport::hashNumber($search);
            $query->where(function ($q) use ($search, $hash) {
                $q->where('tracking_number', 'like', "%{$search}%")
                    ->orWhere('passport_number_hash', $hash)
                    ->orWhereHas('holder', fn ($hq) => $hq->where('surname', 'like', "%{$search}%")->orWhere('other_names', 'like', "%{$search}%"));
            });
        }

        if ($status = $request->input('status')) {
            $query->where('operational_status', $status);
        }

        $paginated = $query->latest()->paginate(20);

        return response()->json([
            'data' => $paginated->getCollection()->map(fn (Passport $p) => [
                'id' => $p->id,
                'tracking_number' => $p->tracking_number,
                'passport_number_masked' => $p->passport_number_masked,
                'holder_name' => $p->holder?->full_name,
                'nationality' => $p->holder?->nationality?->name,
                'issuing_country' => $p->issuingCountry?->name,
                'passport_type' => $p->passportType?->name,
                'operational_status' => $p->operational_status->value,
                'operational_status_label' => $p->operational_status->label(),
                'has_legal_hold' => $p->has_legal_hold,
                'has_investigative_hold' => $p->has_investigative_hold,
                'storage_location' => $p->currentStorageLocation?->location_code,
                'current_custodian' => $p->currentCustodian?->display_identity,
            ]),
            'meta' => [
                'current_page' => $paginated->currentPage(),
                'last_page' => $paginated->lastPage(),
                'total' => $paginated->total(),
            ],
        ]);
    }

    /**
     * Resolve Opaque QR Token
     *
     * Resolves an opaque QR token scanned by a mobile device into an authenticated passport summary.
     *
     * @urlParam token string required Opaque 48-character random tracking token.
     */
    public function resolveQr(Request $request, string $token): JsonResponse
    {
        abort_unless($request->user()?->can('passports.view'), 403);

        $passport = Passport::query()
            ->with(['holder.nationality', 'issuingCountry', 'currentStorageLocation', 'currentCustodian'])
            ->where('qr_token', $token)
            ->firstOrFail();

        $this->audit->log(
            category: 'passport',
            action: 'api_qr_resolved',
            description: "API QR lookup resolved {$passport->tracking_number} by {$request->user()->service_number}.",
            auditable: $passport,
            actor: $request->user()
        );

        return response()->json([
            'tracking_number' => $passport->tracking_number,
            'passport_number_masked' => $passport->passport_number_masked,
            'holder_name' => $passport->holder?->full_name,
            'operational_status' => $passport->operational_status->value,
            'operational_status_label' => $passport->operational_status->label(),
            'storage_location' => $passport->currentStorageLocation?->location_code,
            'current_custodian' => $passport->currentCustodian?->display_identity,
            'has_active_hold' => $passport->hasAnyActiveHold(),
            'detail_url' => route('passports.show', $passport),
        ]);
    }

    /**
     * Live Dashboard KPI Summary
     *
     * Returns live database statistics for management monitoring.
     */
    public function summary(Request $request): JsonResponse
    {
        abort_unless($request->user()?->can('dashboard.view'), 403);

        $data = $this->analytics->getDashboardData();

        return response()->json([
            'kpis' => $data['kpis'],
            'storage_inventory' => $data['storage_inventory'],
        ]);
    }
}
