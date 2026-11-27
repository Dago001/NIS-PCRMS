<?php

namespace App\Http\Controllers;

use App\Models\InvestigationCase;
use App\Models\InvestigationDocument;
use App\Models\InvestigationPassport;
use App\Models\Passport;
use App\Models\User;
use App\Services\DocumentSecurityService;
use App\Services\InvestigationService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class InvestigationController extends Controller
{
    public function __construct(
        private readonly InvestigationService $investigationService,
        private readonly DocumentSecurityService $documentService
    ) {}

    public function index(Request $request): View
    {
        abort_unless($request->user()->can('investigations.view'), 403);

        $cases = InvestigationCase::query()
            ->with(['leadInvestigator', 'passportLinks.passport'])
            ->withCount(['passports', 'documents', 'notes'])
            ->when($request->input('status'), fn ($q, $s) => $q->where('status', $s))
            ->when($request->input('q'), function ($q, $search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('case_reference', 'like', "%{$search}%")
                        ->orWhere('title', 'like', "%{$search}%")
                        ->orWhere('nature_of_investigation', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $activeHoldsCount = InvestigationPassport::where('hold_active', true)->count();
        $canCreate = $request->user()->can('investigations.create');

        return view('investigations.index', [
            'cases' => $cases,
            'activeHoldsCount' => $activeHoldsCount,
            'officers' => $canCreate ? User::where('account_status', 'active')->select(['id', 'name', 'rank', 'service_number'])->orderBy('name')->get() : collect(),
            'passports' => $canCreate ? Passport::where('is_draft', false)->whereNotIn('operational_status', ['released'])->with('holder')->latest()->limit(100)->get() : collect(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('investigations.create'), 403);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'lead_investigator_id' => ['required', 'integer', 'exists:users,id'],
            'department' => ['nullable', 'string', 'max:120'],
            'unit' => ['nullable', 'string', 'max:120'],
            'investigation_date' => ['required', 'date', 'before_or_equal:today'],
            'nature_of_investigation' => ['required', 'string', 'max:120'],
            'summary' => ['nullable', 'string', 'max:5000'],
            'passport_ids' => ['nullable', 'array'],
            'passport_ids.*' => ['integer', 'exists:passports,id'],
            'initial_hold_type' => ['nullable', 'in:none,investigative_hold,legal_hold'],
            'hold_reason' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $case = $this->investigationService->createCase($validated, $request->user());
        } catch (DomainException $e) {
            return back()->withInput()->withErrors(['title' => $e->getMessage()]);
        }

        return redirect()->route('investigations.show', $case)
            ->with('success', "Investigation case {$case->case_reference} opened successfully.");
    }

    public function show(Request $request, InvestigationCase $investigation): View
    {
        abort_unless($request->user()->can('investigations.view'), 403);

        $investigation->load([
            'leadInvestigator',
            'creator',
            'closer',
            'passportLinks.passport.holder',
            'passportLinks.holdImposedBy',
            'passportLinks.holdLiftedBy',
            'documents.uploader',
            'documents.passport',
            'notes.author',
            'notes.passport',
        ]);

        $availablePassports = Passport::query()
            ->where('is_draft', false)
            ->whereNotIn('operational_status', ['released'])
            ->with('holder')
            ->latest()
            ->limit(100)
            ->get();

        return view('investigations.show', [
            'case' => $investigation,
            'availablePassports' => $availablePassports,
        ]);
    }

    public function update(Request $request, InvestigationCase $investigation): RedirectResponse
    {
        abort_unless($request->user()->can('investigations.update'), 403);

        $validated = $request->validate([
            'status' => ['required', 'in:open,active,suspended,concluded,closed'],
            'summary' => ['nullable', 'string', 'max:5000'],
            'outcome' => ['nullable', 'string', 'max:5000'],
            'closure_date' => ['nullable', 'date'],
        ]);

        $this->investigationService->updateCaseOutcome($investigation, $validated, $request->user());

        return back()->with('success', "Investigation case {$investigation->case_reference} updated.");
    }

    public function linkPassport(Request $request, InvestigationCase $investigation): RedirectResponse
    {
        abort_unless($request->user()->can('investigations.update'), 403);

        $validated = $request->validate([
            'passport_id' => ['required', 'integer', 'exists:passports,id'],
            'role_in_case' => ['required', 'string', 'max:80'],
            'hold_type' => ['nullable', 'in:none,investigative_hold,legal_hold'],
            'hold_reason' => ['nullable', 'string', 'max:1000'],
        ]);

        $passport = Passport::findOrFail($validated['passport_id']);

        try {
            $this->investigationService->linkPassport(
                $investigation,
                $passport,
                $request->user(),
                $validated['role_in_case'],
                $validated['hold_type'] ?? 'none',
                $validated['hold_reason'] ?? null
            );
        } catch (DomainException $e) {
            return back()->withErrors(['passport_id' => $e->getMessage()]);
        }

        return back()->with('success', "Passport {$passport->tracking_number} linked to case {$investigation->case_reference}.");
    }

    public function imposeHold(Request $request, InvestigationPassport $link): RedirectResponse
    {
        abort_unless($request->user()->can('investigations.manage_holds'), 403);

        $validated = $request->validate([
            'hold_type' => ['required', 'in:legal_hold,investigative_hold'],
            'hold_reason' => ['required', 'string', 'min:10', 'max:1000'],
        ]);

        try {
            $this->investigationService->imposeHold($link, $validated['hold_type'], $validated['hold_reason'], $request->user());
        } catch (DomainException $e) {
            return back()->withErrors(['hold_reason' => $e->getMessage()]);
        }

        return back()->with('warning', 'Hold imposed on passport. Normal release workflow is now blocked.');
    }

    public function liftHold(Request $request, InvestigationPassport $link): RedirectResponse
    {
        abort_unless($request->user()->can('investigations.lift_holds'), 403);

        $validated = $request->validate([
            'hold_lift_reason' => ['required', 'string', 'min:10', 'max:1000'],
        ]);

        try {
            $this->investigationService->liftHold($link, $validated['hold_lift_reason'], $request->user());
        } catch (DomainException $e) {
            return back()->withErrors(['hold_lift_reason' => $e->getMessage()]);
        }

        return back()->with('success', 'Hold lifted with recorded supervisory justification.');
    }

    public function addNote(Request $request, InvestigationCase $investigation): RedirectResponse
    {
        abort_unless($request->user()->can('investigations.update'), 403);

        $validated = $request->validate([
            'passport_id' => ['nullable', 'integer', 'exists:passports,id'],
            'note_type' => ['required', 'in:progress,finding,hold_justification,clearance,general'],
            'content' => ['required', 'string', 'min:5', 'max:5000'],
            'is_confidential' => ['nullable', 'boolean'],
        ]);

        $this->investigationService->addNote($investigation, $validated, $request->user());

        return back()->with('success', 'Investigation note recorded in case dossier.');
    }

    public function uploadDocument(Request $request, InvestigationCase $investigation): RedirectResponse
    {
        abort_unless($request->user()->can('documents.upload') && $request->user()->can('investigations.update'), 403);

        $maxKb = (int) config('nis.documents.max_upload_kb', 10240);
        $validated = $request->validate([
            'passport_id' => ['nullable', 'integer', 'exists:passports,id'],
            'document_type' => ['required', 'string', 'max:60'],
            'title' => ['required', 'string', 'max:180'],
            'document_file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', "max:{$maxKb}"],
        ]);

        $passport = ! empty($validated['passport_id']) ? Passport::find($validated['passport_id']) : null;

        try {
            $this->documentService->storeInvestigationDocument(
                $investigation,
                $passport,
                $request->file('document_file'),
                $validated['document_type'],
                $validated['title'],
                $request->user()
            );
        } catch (\RuntimeException $e) {
            return back()->withErrors(['document_file' => $e->getMessage()]);
        }

        return back()->with('success', 'Investigation evidence uploaded securely to the encrypted vault.');
    }

    public function downloadDocument(Request $request, InvestigationCase $investigation, InvestigationDocument $document): StreamedResponse
    {
        abort_unless($request->user()->can('documents.download') && $request->user()->can('investigations.view'), 403);
        abort_unless($document->investigation_case_id === $investigation->id, 404);

        return $this->documentService->streamInvestigationDocument($document, $request->user(), inline: $request->boolean('inline'));
    }
}
