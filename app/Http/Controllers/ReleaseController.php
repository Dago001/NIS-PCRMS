<?php

namespace App\Http\Controllers;

use App\Models\Passport;
use App\Models\ReleaseReceipt;
use App\Models\ReleaseRequest;
use App\Services\ReleaseService;
use App\Support\NisValidation;
use Barryvdh\DomPDF\Facade\Pdf;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use Symfony\Component\HttpFoundation\Response;

class ReleaseController extends Controller
{
    public function __construct(private readonly ReleaseService $releaseService) {}

    public function index(Request $request): View
    {
        abort_unless($request->user()->can('releases.view'), 403);

        $requests = ReleaseRequest::query()
            ->with(['passport.holder', 'requester', 'releaser', 'receipt', 'approvals.approver'])
            ->when($request->input('status'), fn ($q, $s) => $q->where('status', $s))
            ->when($request->input('q'), function ($q, $search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('request_ref', 'like', "%{$search}%")
                        ->orWhere('claimant_full_name', 'like', "%{$search}%")
                        ->orWhereHas('passport', fn ($pq) => $pq->where('tracking_number', 'like', "%{$search}%"));
                });
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $eligiblePassports = $request->user()->can('releases.create')
            ? Passport::query()
                ->with(['holder', 'currentStorageLocation'])
                ->where('is_draft', false)
                ->where('has_legal_hold', false)
                ->where('has_investigative_hold', false)
                ->whereIn('operational_status', ['in_storage', 'under_investigation'])
                ->latest()
                ->limit(100)
                ->get()
            : collect();

        return view('releases.index', [
            'releaseRequests' => $requests,
            'eligiblePassports' => $eligiblePassports,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('releases.create'), 403);

        $validated = $request->validate([
            'passport_id' => ['required', 'integer', 'exists:passports,id'],
            'claimant_full_name' => ['required', 'string', 'max:180'],
            'claimant_relationship' => ['required', 'in:holder,legal_representative,next_of_kin,diplomatic_officer,authorised_agent'],
            'claimant_id_type' => ['required', 'string', 'max:80'],
            'claimant_id_number' => ['required', 'string', 'min:4', 'max:80'],
            'claimant_phone' => NisValidation::phoneRules(required: false),
            'claimant_email' => ['nullable', 'email', 'max:150'],
            'claimant_address' => ['nullable', 'string', 'max:300'],
            'entitlement_basis' => ['required', 'string', 'min:10', 'max:2000'],
            'request_notes' => ['nullable', 'string', 'max:2000'],
        ], NisValidation::messages());

        $passport = Passport::findOrFail($validated['passport_id']);

        try {
            $releaseRequest = $this->releaseService->createReleaseRequest($passport, $validated, $request->user());
        } catch (DomainException $e) {
            return back()->withInput()->withErrors(['passport_id' => $e->getMessage()]);
        }

        return redirect()->route('releases.show', $releaseRequest)
            ->with('success', "Release request {$releaseRequest->request_ref} initiated. Proceed to claimant identity, entitlement, and hold verification.");
    }

    public function show(Request $request, ReleaseRequest $release): View
    {
        abort_unless($request->user()->can('releases.view'), 403);

        $release->load([
            'passport.holder.nationality',
            'passport.issuingCountry',
            'passport.passportType',
            'passport.currentStorageLocation',
            'passport.investigationLinks.investigationCase',
            'requester',
            'releaser',
            'verifications.verifier',
            'approvals.approver',
            'receipt.releaser',
            'receipt.approver',
        ]);

        return view('releases.show', [
            'release' => $release,
        ]);
    }

    public function verify(Request $request, ReleaseRequest $release): RedirectResponse
    {
        abort_unless($request->user()->can('releases.verify'), 403);

        $validated = $request->validate([
            'identity_verified' => ['required', 'boolean'],
            'entitlement_verified' => ['required', 'boolean'],
            'identity_verification_method' => ['required', 'string', 'max:120'],
            'identity_findings' => ['required', 'string', 'max:1000'],
            'entitlement_verification_method' => ['required', 'string', 'max:120'],
            'entitlement_findings' => ['required', 'string', 'max:1000'],
        ]);

        try {
            $updated = $this->releaseService->recordVerification($release, $validated, $request->user());
        } catch (DomainException $e) {
            return back()->withErrors(['verification' => $e->getMessage()]);
        }

        $msg = $updated->status === 'pending_approval'
            ? 'Identity, entitlement, and hold clearance checks passed. Submitted for supervisor approval.'
            : 'Verification records saved. Complete all required verification checks before approval.';

        return back()->with('success', $msg);
    }

    public function decideApproval(Request $request, ReleaseRequest $release): RedirectResponse
    {
        abort_unless($request->user()->can('releases.approve'), 403);

        $validated = $request->validate([
            'decision' => ['required', 'in:approved,rejected'],
            'remarks' => ['required', 'string', 'min:5', 'max:1000'],
        ]);

        try {
            $this->releaseService->decideApproval($release, $request->user(), $validated['decision'], $validated['remarks']);
        } catch (DomainException $e) {
            return back()->withErrors(['approval' => $e->getMessage()]);
        }

        return back()->with('success', "Release request {$release->request_ref} {$validated['decision']} successfully.");
    }

    public function executeHandover(Request $request, ReleaseRequest $release): RedirectResponse
    {
        abort_unless($request->user()->can('releases.execute'), 403);

        $validated = $request->validate([
            'recipient_acknowledgement_ref' => ['nullable', 'string', 'max:100'],
            'acknowledgement_statement' => ['required', 'string', 'min:10', 'max:2000'],
            'handover_notes' => ['nullable', 'string', 'max:2000'],
            'confirm_recipient_acknowledgement' => ['accepted'],
        ]);

        try {
            $receipt = $this->releaseService->executeHandoverAndIssueReceipt($release, $validated, $request->user());
        } catch (DomainException $e) {
            return back()->withErrors(['handover' => $e->getMessage()]);
        }

        return redirect()->route('releases.receipt', $receipt)
            ->with('success', "Passport formally released! Official Release Receipt {$receipt->receipt_number} generated.");
    }

    public function receipt(Request $request, ReleaseReceipt $receipt): Response
    {
        abort_unless($request->user()->can('releases.view'), 403);

        $receipt->load([
            'passport.holder.nationality',
            'passport.issuingCountry',
            'passport.passportType',
            'releaseRequest.requester',
            'releaser',
            'approver',
        ]);

        $qrSvgBase64 = base64_encode((string) QrCode::format('svg')->size(120)->margin(1)->generate("NIS-RECEIPT:{$receipt->receipt_number}:{$receipt->verification_code}"));

        if ($request->boolean('pdf')) {
            $pdf = Pdf::loadView('releases.receipt-pdf', [
                'receipt' => $receipt,
                'qrSvgBase64' => $qrSvgBase64,
            ]);

            return $pdf->download("Release-Receipt-{$receipt->receipt_number}.pdf");
        }

        return response()->view('releases.receipt', [
            'receipt' => $receipt,
            'qrSvgBase64' => $qrSvgBase64,
        ]);
    }
}
