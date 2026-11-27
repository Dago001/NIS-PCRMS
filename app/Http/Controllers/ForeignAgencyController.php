<?php

namespace App\Http\Controllers;

use App\Models\Country;
use App\Models\DiplomaticMission;
use App\Models\ForeignAgency;
use App\Services\AuditService;
use App\Support\NisValidation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ForeignAgencyController extends Controller
{
    public function __construct(private readonly AuditService $audit) {}

    public function index(Request $request): View
    {
        abort_unless($request->user()->can('agencies.view'), 403);

        $agencies = ForeignAgency::query()
            ->with('country')
            ->withCount('recoveryRecords')
            ->when($request->input('q'), fn ($q, $s) => $q->where(fn ($sub) => $sub->where('name', 'like', "%{$s}%")->orWhere('code', 'like', "%{$s}%")))
            ->when($request->integer('country_id') ?: null, fn ($q, $c) => $q->where('country_id', $c))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        $missions = DiplomaticMission::query()
            ->with('country')
            ->withCount('recoveryRecords')
            ->orderBy('name')
            ->get();

        return view('agencies.index', [
            'agencies' => $agencies,
            'missions' => $missions,
            'countries' => Country::where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function storeAgency(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('agencies.manage'), 403);

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:40', 'unique:foreign_agencies,code'],
            'name' => ['required', 'string', 'max:180'],
            'agency_type' => ['required', 'string', 'max:80'],
            'country_id' => ['required', 'integer', 'exists:countries,id'],
            'city' => ['nullable', 'string', 'max:100'],
            'contact_person' => ['nullable', 'string', 'max:120'],
            'contact_email' => ['nullable', 'email', 'max:150'],
            'contact_phone' => NisValidation::phoneRules(required: false),
            'notes' => ['nullable', 'string', 'max:2000'],
        ], NisValidation::messages());

        $agency = ForeignAgency::create([
            'code' => strtoupper(trim($validated['code'])),
            'name' => $validated['name'],
            'agency_type' => $validated['agency_type'],
            'country_id' => $validated['country_id'],
            'city' => $validated['city'] ?? null,
            'contact_person' => $validated['contact_person'] ?? null,
            'contact_email_encrypted' => $validated['contact_email'] ?? null,
            'contact_phone_encrypted' => $validated['contact_phone'] ?? null,
            'notes' => $validated['notes'] ?? null,
            'is_active' => true,
        ]);

        $this->audit->log('system', 'foreign_agency_created', "Registered foreign agency {$agency->name} ({$agency->code}).", $agency, null, ['code' => $agency->code, 'name' => $agency->name], null, $request->user());

        return back()->with('success', "Foreign agency {$agency->name} registered.");
    }

    public function storeMission(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('agencies.manage'), 403);

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:30', 'unique:diplomatic_missions,code'],
            'name' => ['required', 'string', 'max:180'],
            'mission_type' => ['required', 'in:Embassy,High Commission,Consulate General,Permanent Mission'],
            'country_id' => ['required', 'integer', 'exists:countries,id'],
            'city' => ['required', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:255'],
            'contact_email' => ['nullable', 'email', 'max:150'],
            'contact_phone' => NisValidation::phoneRules(required: false),
        ], NisValidation::messages());

        $mission = DiplomaticMission::create(array_merge($validated, [
            'code' => strtoupper(trim($validated['code'])),
            'is_active' => true,
        ]));

        $this->audit->log('system', 'diplomatic_mission_created', "Registered diplomatic mission {$mission->name} ({$mission->code}).", $mission, null, ['code' => $mission->code, 'name' => $mission->name], null, $request->user());

        return back()->with('success', "Diplomatic mission {$mission->name} registered.");
    }
}
