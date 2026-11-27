<?php

namespace App\Http\Controllers;

use App\Enums\CustodyTransactionType;
use App\Models\CustodyAssignment;
use App\Models\CustodyTransaction;
use App\Models\DiplomaticMission;
use App\Models\ForeignAgency;
use App\Models\Formation;
use App\Models\Passport;
use App\Models\StorageEnvelope;
use App\Models\TransferRequest;
use App\Models\User;
use App\Services\CustodyService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustodyController extends Controller
{
    public function __construct(private readonly CustodyService $custodyService) {}

    public function index(Request $request): View
    {
        abort_unless($request->user()->can('custody.view'), 403);

        $pendingAcknowledgements = TransferRequest::query()
            ->with(['passport.holder', 'fromOfficer', 'toOfficer', 'requester'])
            ->where('status', 'pending_acknowledgement')
            ->latest()
            ->get();

        $pendingApprovals = TransferRequest::query()
            ->with(['passport.holder', 'fromOfficer', 'toFormation', 'toForeignAgency', 'toDiplomaticMission', 'requester'])
            ->where('status', 'pending_approval')
            ->latest()
            ->get();

        $overdueAssignments = CustodyAssignment::query()
            ->with(['passport.holder', 'custodian'])
            ->where('is_active', true)
            ->whereNotNull('expected_return_at')
            ->where('expected_return_at', '<', now())
            ->orderBy('expected_return_at')
            ->get();

        $transactions = CustodyTransaction::query()
            ->with([
                'passport.holder',
                'previousCustodian',
                'newCustodian',
                'previousLocation',
                'newLocation',
                'initiatingOfficer',
                'receivingOfficer',
                'approvingOfficer',
            ])
            ->when($request->input('type'), fn ($q, $type) => $q->where('transaction_type', $type))
            ->when($request->input('q'), function ($q, $search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('transaction_ref', 'like', "%{$search}%")
                        ->orWhereHas('passport', fn ($pq) => $pq->where('tracking_number', 'like', "%{$search}%"));
                });
            })
            ->latest('transaction_at')
            ->paginate(20)
            ->withQueryString();

        $canInitiate = $request->user()->can('custody.initiate');
        $canReturn = $request->user()->can('custody.return') || $request->user()->can('storage.assign');

        $eligiblePassports = $canInitiate
            ? Passport::query()
                ->with(['holder', 'currentStorageLocation', 'currentCustodian'])
                ->where('is_draft', false)
                ->whereNotIn('operational_status', ['released'])
                ->latest()
                ->limit(100)
                ->get()
            : collect();

        $availableEnvelopes = $canReturn
            ? StorageEnvelope::query()
                ->with('box.shelf.cabinet.room')
                ->where('is_active', true)
                ->whereDoesntHave('activeLocation')
                ->limit(100)
                ->get()
            : collect();

        return view('custody.index', [
            'pendingAcknowledgements' => $pendingAcknowledgements,
            'pendingApprovals' => $pendingApprovals,
            'overdueAssignments' => $overdueAssignments,
            'transactions' => $transactions,
            'eligiblePassports' => $eligiblePassports,
            'availableEnvelopes' => $availableEnvelopes,
            'officers' => $canInitiate ? User::where('account_status', 'active')->select(['id', 'name', 'rank', 'service_number'])->orderBy('name')->get() : collect(),
            'formations' => $canInitiate ? Formation::where('is_active', true)->select(['id', 'name', 'code'])->orderBy('name')->get() : collect(),
            'foreignAgencies' => $canInitiate ? ForeignAgency::where('is_active', true)->select(['id', 'name', 'code'])->orderBy('name')->get() : collect(),
            'diplomaticMissions' => $canInitiate ? DiplomaticMission::where('is_active', true)->select(['id', 'name', 'code'])->orderBy('name')->get() : collect(),
            'transactionTypes' => CustodyTransactionType::options(),
        ]);
    }

    public function initiate(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('custody.initiate'), 403);

        $validated = $request->validate([
            'passport_id' => ['required', 'integer', 'exists:passports,id'],
            'transfer_type' => ['required', 'in:retrieval,temporary_issuance,officer_transfer,unit_transfer,formation_transfer,foreign_authority_transfer,diplomatic_mission_transfer'],
            'to_officer_id' => ['nullable', 'integer', 'exists:users,id'],
            'to_formation_id' => ['nullable', 'integer', 'exists:formations,id'],
            'to_foreign_agency_id' => ['nullable', 'integer', 'exists:foreign_agencies,id'],
            'to_diplomatic_mission_id' => ['nullable', 'integer', 'exists:diplomatic_missions,id'],
            'to_unit_name' => ['nullable', 'string', 'max:140'],
            'external_recipient_name' => ['nullable', 'string', 'max:160'],
            'external_recipient_reference' => ['nullable', 'string', 'max:120'],
            'expected_return_at' => ['nullable', 'date'],
            'reason' => ['required', 'string', 'max:1000'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $passport = Passport::findOrFail($validated['passport_id']);

        try {
            $transfer = $this->custodyService->initiateTransferOrRetrieval($passport, $validated, $request->user());
        } catch (DomainException $e) {
            return back()->withInput()->withErrors(['passport_id' => $e->getMessage()]);
        }

        $msg = $transfer->status === 'pending_approval'
            ? "External transfer request {$transfer->request_ref} submitted for supervisor approval."
            : "Custody transfer {$transfer->request_ref} initiated. Handover will finalise once the receiving officer acknowledges receipt.";

        return back()->with('success', $msg);
    }

    public function acknowledge(Request $request, TransferRequest $transferRequest): RedirectResponse
    {
        abort_unless($request->user()->can('custody.acknowledge'), 403);

        $validated = $request->validate([
            'acknowledgement_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $this->custodyService->acknowledgeTransfer($transferRequest, $request->user(), $validated['acknowledgement_notes'] ?? null);
        } catch (DomainException $e) {
            return back()->withErrors(['custody' => $e->getMessage()]);
        }

        return back()->with('success', "Custody handover {$transferRequest->request_ref} acknowledged and completed.");
    }

    public function decideApproval(Request $request, TransferRequest $transferRequest): RedirectResponse
    {
        abort_unless($request->user()->can('custody.approve_external'), 403);

        $validated = $request->validate([
            'decision' => ['required', 'in:approved,rejected'],
            'remarks' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $this->custodyService->decideTransferApproval(
                $transferRequest,
                $request->user(),
                $validated['decision'],
                $validated['remarks'] ?? null
            );
        } catch (DomainException $e) {
            return back()->withErrors(['custody' => $e->getMessage()]);
        }

        return back()->with('success', "Transfer request {$transferRequest->request_ref} has been {$validated['decision']}.");
    }

    public function returnToStorage(Request $request, Passport $passport): RedirectResponse
    {
        abort_unless($request->user()->can('custody.return') || $request->user()->can('storage.assign'), 403);

        $validated = $request->validate([
            'storage_envelope_id' => ['required', 'integer', 'exists:storage_envelopes,id'],
            'reason' => ['required', 'string', 'max:500'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $envelope = StorageEnvelope::findOrFail($validated['storage_envelope_id']);

        try {
            $this->custodyService->returnToStorage($passport, $envelope, $request->user(), $validated['reason'], $validated['notes'] ?? null);
        } catch (DomainException $e) {
            return back()->withErrors(['storage_envelope_id' => $e->getMessage()]);
        }

        return back()->with('success', "Passport {$passport->tracking_number} returned to physical storage successfully.");
    }
}
