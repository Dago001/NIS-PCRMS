<?php

namespace App\Http\Controllers;

use App\Enums\PassportStatus;
use App\Exports\TabularReportExport;
use App\Models\Country;
use App\Models\CustodyTransaction;
use App\Models\Passport;
use App\Models\StorageLocation;
use App\Models\User;
use App\Services\AuditService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\Response;

class ReportController extends Controller
{
    public const REPORT_TYPES = [
        'total_inventory' => 'Total Passport Inventory',
        'by_recovery_country' => 'Passports by Recovery Country',
        'by_issuing_country' => 'Passports by Issuing Country',
        'by_nationality' => 'Passports by Nationality',
        'by_recovery_category' => 'Passports by Recovery Category',
        'by_foreign_agency' => 'Passports Received from Foreign Agencies',
        'by_diplomatic_mission' => 'Passports Received through Diplomatic Missions',
        'under_investigation' => 'Passports Under Investigation & Holds',
        'temporarily_issued' => 'Passports Temporarily Issued',
        'awaiting_collection' => 'Passports Awaiting Collection / Approval',
        'released' => 'Passports Released',
        'transferred' => 'Passports Transferred',
        'by_storage_location' => 'Inventory by Physical Storage Location',
        'officer_custody_activities' => 'Officer Custody Activities',
        'movement_histories' => 'Complete Passport Movement Histories',
    ];

    public function __construct(private readonly AuditService $audit) {}

    public function index(Request $request): View
    {
        abort_unless($request->user()->can('reports.view'), 403);

        $reportType = (string) $request->input('report_type', 'total_inventory');
        if (! array_key_exists($reportType, self::REPORT_TYPES)) {
            $reportType = 'total_inventory';
        }

        $report = $this->buildReportData($reportType, $request);

        return view('reports.index', [
            'reportTypes' => self::REPORT_TYPES,
            'selectedType' => $reportType,
            'reportTitle' => self::REPORT_TYPES[$reportType],
            'headings' => $report['headings'],
            'rows' => $report['rows'],
            'summary' => $report['summary'],
            'countries' => Country::where('is_active', true)->orderBy('name')->get(),
            'officers' => User::orderBy('name')->get(),
            'statuses' => PassportStatus::options(),
        ]);
    }

    public function export(Request $request, string $format): Response
    {
        abort_unless($request->user()->can('reports.export'), 403);
        abort_unless(in_array($format, ['pdf', 'xlsx', 'csv'], true), 400);

        $reportType = (string) $request->input('report_type', 'total_inventory');
        if (! array_key_exists($reportType, self::REPORT_TYPES)) {
            $reportType = 'total_inventory';
        }

        $report = $this->buildReportData($reportType, $request);
        $title = self::REPORT_TYPES[$reportType];
        $filenameBase = 'NIS-PCRMS-'.str_replace('_', '-', $reportType).'-'.now()->format('Ymd-His');

        // Log EVERY sensitive report export in immutable audit_logs
        $this->audit->log(
            category: 'report',
            action: "report_exported_{$format}",
            description: "Officer {$request->user()->display_identity} exported '{$title}' report as ".strtoupper($format).' ('.count($report['rows']).' rows).',
            metadata: [
                'report_type' => $reportType,
                'format' => $format,
                'row_count' => count($report['rows']),
                'filters' => array_filter($request->only(['date_from', 'date_to', 'country_id', 'officer_id', 'status'])),
            ],
            actor: $request->user()
        );

        if ($format === 'xlsx') {
            return Excel::download(new TabularReportExport($report['headings'], $report['rows']), "{$filenameBase}.xlsx");
        }

        if ($format === 'csv') {
            return response()->streamDownload(function () use ($report) {
                $handle = fopen('php://output', 'w');
                fputcsv($handle, $report['headings']);
                foreach ($report['rows'] as $row) {
                    $safeRow = array_map(static function (mixed $cell): mixed {
                        if (is_string($cell) && $cell !== '' && preg_match('/^[=+\-@\t\r]/', $cell) === 1) {
                            return "'".$cell;
                        }

                        return $cell;
                    }, $row);
                    fputcsv($handle, $safeRow);
                }
                fclose($handle);
            }, "{$filenameBase}.csv", [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Cache-Control' => 'no-store, private',
            ]);
        }

        $pdf = Pdf::loadView('reports.pdf', [
            'title' => $title,
            'headings' => $report['headings'],
            'rows' => $report['rows'],
            'summary' => $report['summary'],
            'generatedBy' => $request->user(),
            'generatedAt' => now(),
            'filters' => array_filter($request->only(['date_from', 'date_to', 'country_id', 'officer_id', 'status'])),
        ])->setPaper('a4', 'landscape');

        return $pdf->download("{$filenameBase}.pdf");
    }

    /**
     * @return array{headings: array<int, string>, rows: array<int, array<int, mixed>>, summary: array<string, mixed>}
     */
    private function buildReportData(string $reportType, Request $request): array
    {
        $dateFrom = $request->input('date_from');
        $dateTo = $request->input('date_to');
        $countryId = $request->input('country_id');
        $officerId = $request->input('officer_id');
        $status = $request->input('status');

        $basePassportQuery = Passport::query()
            ->with(['holder.nationality', 'issuingCountry', 'passportType', 'recoveryRecord.recoveryCountry', 'recoveryRecord.category', 'recoveryRecord.foreignAgency', 'recoveryRecord.diplomaticMission', 'currentStorageLocation', 'currentCustodian'])
            ->when($dateFrom, fn ($q) => $q->whereDate('created_at', '>=', $dateFrom))
            ->when($dateTo, fn ($q) => $q->whereDate('created_at', '<=', $dateTo))
            ->when($countryId, fn ($q) => $q->where(fn ($sub) => $sub->where('issuing_country_id', $countryId)->orWhereHas('recoveryRecord', fn ($r) => $r->where('recovery_country_id', $countryId))))
            ->when($officerId, fn ($q) => $q->where(fn ($sub) => $sub->where('registered_by', $officerId)->orWhere('current_custodian_id', $officerId)))
            ->when($status, fn ($q) => $q->where('operational_status', $status));

        if (in_array($reportType, ['total_inventory', 'under_investigation', 'temporarily_issued', 'awaiting_collection', 'released', 'transferred'], true)) {
            $q = clone $basePassportQuery;
            match ($reportType) {
                'under_investigation' => $q->where(fn ($s) => $s->where('operational_status', PassportStatus::UNDER_INVESTIGATION->value)->orWhere('has_legal_hold', true)->orWhere('has_investigative_hold', true)),
                'temporarily_issued' => $q->where('operational_status', PassportStatus::TEMPORARILY_ISSUED->value),
                'awaiting_collection' => $q->whereIn('operational_status', [PassportStatus::AWAITING_VERIFICATION->value, PassportStatus::AWAITING_RELEASE_APPROVAL->value, PassportStatus::APPROVED_FOR_RELEASE->value]),
                'released' => $q->where('operational_status', PassportStatus::RELEASED->value),
                'transferred' => $q->where('operational_status', PassportStatus::TRANSFERRED->value),
                default => null,
            };

            $items = $q->latest()->limit(500)->get();
            $rows = $items->map(fn (Passport $p) => [
                $p->tracking_number,
                $p->passport_number_masked,
                $p->holder?->full_name ?? '-',
                $p->holder?->nationality?->name ?? '-',
                $p->issuingCountry?->name ?? '-',
                $p->recoveryRecord?->recoveryCountry?->name ?? '-',
                $p->recoveryRecord?->category?->name ?? '-',
                $p->operational_status->label(),
                $p->currentStorageLocation?->location_code ?? 'Not in Vault',
                $p->currentCustodian?->display_identity ?? '-',
                $p->created_at?->format('Y-m-d'),
            ])->all();

            return [
                'headings' => ['Tracking Ref', 'Passport No (Masked)', 'Holder Name', 'Nationality', 'Issuing Country', 'Recovery Country', 'Category', 'Status', 'Physical Location', 'Custodian', 'Date Logged'],
                'rows' => $rows,
                'summary' => ['total_records' => count($rows)],
            ];
        }

        if ($reportType === 'by_recovery_country') {
            $data = DB::table('recovery_records')
                ->join('countries', 'recovery_records.recovery_country_id', '=', 'countries.id')
                ->join('passports', 'recovery_records.passport_id', '=', 'passports.id')
                ->when($dateFrom, fn ($q) => $q->whereDate('passports.created_at', '>=', $dateFrom))
                ->when($dateTo, fn ($q) => $q->whereDate('passports.created_at', '<=', $dateTo))
                ->select('countries.name', 'countries.region', DB::raw('COUNT(*) as total'))
                ->groupBy('countries.id', 'countries.name', 'countries.region')
                ->orderByDesc('total')
                ->get();

            return [
                'headings' => ['Recovery Country', 'Region', 'Passports Recovered'],
                'rows' => $data->map(fn ($r) => [$r->name, $r->region ?? '-', (int) $r->total])->all(),
                'summary' => ['total_records' => $data->sum('total')],
            ];
        }

        if ($reportType === 'by_issuing_country') {
            $data = DB::table('passports')
                ->join('countries', 'passports.issuing_country_id', '=', 'countries.id')
                ->when($dateFrom, fn ($q) => $q->whereDate('passports.created_at', '>=', $dateFrom))
                ->when($dateTo, fn ($q) => $q->whereDate('passports.created_at', '<=', $dateTo))
                ->select('countries.name', 'countries.iso3', DB::raw('COUNT(*) as total'))
                ->groupBy('countries.id', 'countries.name', 'countries.iso3')
                ->orderByDesc('total')
                ->get();

            return [
                'headings' => ['Issuing Country', 'ISO3', 'Total Passports'],
                'rows' => $data->map(fn ($r) => [$r->name, $r->iso3, (int) $r->total])->all(),
                'summary' => ['total_records' => $data->sum('total')],
            ];
        }

        if ($reportType === 'by_nationality') {
            $data = DB::table('passports')
                ->join('passport_holders', 'passports.passport_holder_id', '=', 'passport_holders.id')
                ->join('countries', 'passport_holders.nationality_country_id', '=', 'countries.id')
                ->when($dateFrom, fn ($q) => $q->whereDate('passports.created_at', '>=', $dateFrom))
                ->when($dateTo, fn ($q) => $q->whereDate('passports.created_at', '<=', $dateTo))
                ->select(DB::raw('COALESCE(countries.nationality, countries.name) as nationality'), 'countries.name as country', DB::raw('COUNT(*) as total'))
                ->groupBy('countries.id', 'countries.nationality', 'countries.name')
                ->orderByDesc('total')
                ->get();

            return [
                'headings' => ['Holder Nationality', 'Country', 'Total Passports'],
                'rows' => $data->map(fn ($r) => [$r->nationality, $r->country, (int) $r->total])->all(),
                'summary' => ['total_records' => $data->sum('total')],
            ];
        }

        if ($reportType === 'by_recovery_category') {
            $data = DB::table('recovery_records')
                ->join('recovery_categories', 'recovery_records.recovery_category_id', '=', 'recovery_categories.id')
                ->join('passports', 'recovery_records.passport_id', '=', 'passports.id')
                ->when($dateFrom, fn ($q) => $q->whereDate('passports.created_at', '>=', $dateFrom))
                ->when($dateTo, fn ($q) => $q->whereDate('passports.created_at', '<=', $dateTo))
                ->select('recovery_categories.name', 'recovery_categories.code', DB::raw('COUNT(*) as total'))
                ->groupBy('recovery_categories.id', 'recovery_categories.name', 'recovery_categories.code')
                ->orderByDesc('total')
                ->get();

            return [
                'headings' => ['Recovery Category', 'Classification Code', 'Total Passports'],
                'rows' => $data->map(fn ($r) => [$r->name, $r->code, (int) $r->total])->all(),
                'summary' => ['total_records' => $data->sum('total')],
            ];
        }

        if ($reportType === 'by_foreign_agency') {
            $data = DB::table('recovery_records')
                ->join('foreign_agencies', 'recovery_records.foreign_agency_id', '=', 'foreign_agencies.id')
                ->join('countries', 'foreign_agencies.country_id', '=', 'countries.id')
                ->select('foreign_agencies.code', 'foreign_agencies.name', 'foreign_agencies.agency_type', 'countries.name as country', DB::raw('COUNT(*) as total'))
                ->groupBy('foreign_agencies.id', 'foreign_agencies.code', 'foreign_agencies.name', 'foreign_agencies.agency_type', 'countries.name')
                ->orderByDesc('total')
                ->get();

            return [
                'headings' => ['Agency Code', 'Foreign Agency Name', 'Agency Type', 'Country', 'Passports Transmitted'],
                'rows' => $data->map(fn ($r) => [$r->code, $r->name, $r->agency_type, $r->country, (int) $r->total])->all(),
                'summary' => ['total_records' => $data->sum('total')],
            ];
        }

        if ($reportType === 'by_diplomatic_mission') {
            $data = DB::table('recovery_records')
                ->join('diplomatic_missions', 'recovery_records.diplomatic_mission_id', '=', 'diplomatic_missions.id')
                ->join('countries', 'diplomatic_missions.country_id', '=', 'countries.id')
                ->select('diplomatic_missions.code', 'diplomatic_missions.name', 'diplomatic_missions.mission_type', 'countries.name as country', DB::raw('COUNT(*) as total'))
                ->groupBy('diplomatic_missions.id', 'diplomatic_missions.code', 'diplomatic_missions.name', 'diplomatic_missions.mission_type', 'countries.name')
                ->orderByDesc('total')
                ->get();

            return [
                'headings' => ['Mission Code', 'Nigerian Diplomatic Mission', 'Mission Type', 'Host Country', 'Passports Transmitted'],
                'rows' => $data->map(fn ($r) => [$r->code, $r->name, $r->mission_type, $r->country, (int) $r->total])->all(),
                'summary' => ['total_records' => $data->sum('total')],
            ];
        }

        if ($reportType === 'by_storage_location') {
            $locations = StorageLocation::query()
                ->with(['passport.holder', 'room', 'cabinet', 'shelf', 'box', 'envelope', 'assignedBy'])
                ->where('is_active', true)
                ->orderBy('location_code')
                ->limit(500)
                ->get();

            return [
                'headings' => ['Location Code', 'Room', 'Cabinet', 'Shelf', 'Box', 'Envelope', 'Tracking Ref', 'Passport No (Masked)', 'Holder', 'Assigned At'],
                'rows' => $locations->map(fn (StorageLocation $l) => [
                    $l->location_code,
                    $l->room?->code,
                    $l->cabinet?->code,
                    $l->shelf?->code,
                    $l->box?->code,
                    $l->envelope?->code,
                    $l->passport?->tracking_number,
                    $l->passport?->passport_number_masked,
                    $l->passport?->holder?->full_name,
                    $l->assigned_at?->format('Y-m-d H:i'),
                ])->all(),
                'summary' => ['total_records' => $locations->count()],
            ];
        }

        if ($reportType === 'officer_custody_activities') {
            $data = DB::table('custody_transactions')
                ->join('users', 'custody_transactions.initiating_officer_id', '=', 'users.id')
                ->when($dateFrom, fn ($q) => $q->whereDate('custody_transactions.transaction_at', '>=', $dateFrom))
                ->when($dateTo, fn ($q) => $q->whereDate('custody_transactions.transaction_at', '<=', $dateTo))
                ->when($officerId, fn ($q) => $q->where('users.id', $officerId))
                ->select('users.service_number', 'users.rank', 'users.name', DB::raw('COUNT(*) as total_transactions'))
                ->groupBy('users.id', 'users.service_number', 'users.rank', 'users.name')
                ->orderByDesc('total_transactions')
                ->get();

            return [
                'headings' => ['Service Number', 'Rank', 'Officer Name', 'Custody Transactions Initiated'],
                'rows' => $data->map(fn ($r) => [$r->service_number, $r->rank, $r->name, (int) $r->total_transactions])->all(),
                'summary' => ['total_records' => $data->sum('total_transactions')],
            ];
        }

        // Default: Complete passport movement histories
        $txns = CustodyTransaction::query()
            ->with(['passport', 'initiatingOfficer', 'receivingOfficer', 'approvingOfficer', 'previousLocation', 'newLocation'])
            ->when($dateFrom, fn ($q) => $q->whereDate('transaction_at', '>=', $dateFrom))
            ->when($dateTo, fn ($q) => $q->whereDate('transaction_at', '<=', $dateTo))
            ->when($officerId, fn ($q) => $q->where(fn ($sub) => $sub->where('initiating_officer_id', $officerId)->orWhere('receiving_officer_id', $officerId)))
            ->latest('transaction_at')
            ->limit(500)
            ->get();

        return [
            'headings' => ['Txn Ref', 'Timestamp', 'Tracking Ref', 'Transaction Type', 'Initiator', 'Recipient', 'Approver', 'Previous Location', 'New Location', 'Status', 'Reason'],
            'rows' => $txns->map(fn (CustodyTransaction $t) => [
                $t->transaction_ref,
                $t->transaction_at?->format('Y-m-d H:i'),
                $t->passport?->tracking_number,
                $t->transaction_type->label(),
                $t->initiatingOfficer?->display_identity ?? '-',
                $t->receivingOfficer?->display_identity ?? $t->external_recipient ?? '-',
                $t->approvingOfficer?->display_identity ?? '-',
                $t->previousLocation?->location_code ?? '-',
                $t->newLocation?->location_code ?? '-',
                strtoupper($t->status),
                $t->reason,
            ])->all(),
            'summary' => ['total_records' => $txns->count()],
        ];
    }
}
