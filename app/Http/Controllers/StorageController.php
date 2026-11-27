<?php

namespace App\Http\Controllers;

use App\Models\Passport;
use App\Models\StorageBox;
use App\Models\StorageCabinet;
use App\Models\StorageEnvelope;
use App\Models\StorageLocation;
use App\Models\StorageReconciliation;
use App\Models\StorageRoom;
use App\Models\StorageShelf;
use App\Models\User;
use App\Services\AuditService;
use App\Services\StorageService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StorageController extends Controller
{
    public function __construct(
        private readonly StorageService $storageService,
        private readonly AuditService $audit
    ) {}

    public function index(Request $request): View
    {
        abort_unless($request->user()->can('storage.view'), 403);

        $rooms = StorageRoom::query()
            ->with([
                'custodian',
                'cabinets' => fn ($q) => $q->withCount('activeLocations')->with([
                    'custodian',
                    'shelves' => fn ($sq) => $sq->withCount('activeLocations')->with([
                        'boxes' => fn ($bq) => $bq->withCount('activeLocations')->with([
                            'envelopes' => fn ($eq) => $eq->with('activeLocation.passport'),
                        ]),
                    ]),
                ]),
            ])
            ->withCount('activeLocations')
            ->orderBy('code')
            ->get();

        $activeAssignments = StorageLocation::query()
            ->with(['passport.holder', 'room', 'cabinet', 'shelf', 'box', 'envelope', 'assignedBy'])
            ->where('is_active', true)
            ->latest('assigned_at')
            ->paginate(15);

        $reconciliations = StorageReconciliation::query()
            ->with(['room', 'cabinet', 'conductor'])
            ->latest('conducted_at')
            ->limit(10)
            ->get();

        $unassignedPassports = Passport::query()
            ->where('is_draft', false)
            ->whereNull('current_storage_location_id')
            ->whereNotIn('operational_status', ['released', 'transferred'])
            ->with('holder')
            ->latest()
            ->limit(25)
            ->get();

        return view('storage.index', [
            'rooms' => $rooms,
            'activeAssignments' => $activeAssignments,
            'reconciliations' => $reconciliations,
            'unassignedPassports' => $unassignedPassports,
            'officers' => User::where('account_status', 'active')->orderBy('name')->get(),
        ]);
    }

    public function storeRoom(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('storage.manage_structure'), 403);

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:30', 'unique:storage_rooms,code'],
            'name' => ['required', 'string', 'max:120'],
            'building' => ['nullable', 'string', 'max:120'],
            'floor' => ['nullable', 'string', 'max:40'],
            'capacity' => ['required', 'integer', 'min:1', 'max:100000'],
            'custodian_id' => ['nullable', 'integer', 'exists:users,id'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $room = StorageRoom::create(array_merge($validated, ['code' => strtoupper(trim($validated['code']))]));

        $this->audit->log('storage', 'room_created', "Created storage room {$room->code} ({$room->name}).", $room, null, $room->toArray(), null, $request->user());

        return back()->with('success', "Storage room {$room->code} created.");
    }

    public function storeCabinet(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('storage.manage_structure'), 403);

        $validated = $request->validate([
            'storage_room_id' => ['required', 'integer', 'exists:storage_rooms,id'],
            'code' => ['required', 'string', 'max:30'],
            'name' => ['required', 'string', 'max:120'],
            'capacity' => ['required', 'integer', 'min:1', 'max:50000'],
            'custodian_id' => ['nullable', 'integer', 'exists:users,id'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $cabinet = StorageCabinet::create(array_merge($validated, ['code' => strtoupper(trim($validated['code']))]));
        $this->audit->log('storage', 'cabinet_created', "Created cabinet {$cabinet->code} in room #{$cabinet->storage_room_id}.", $cabinet, null, $cabinet->toArray(), null, $request->user());

        return back()->with('success', "Cabinet {$cabinet->code} added.");
    }

    public function storeShelf(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('storage.manage_structure'), 403);

        $validated = $request->validate([
            'storage_cabinet_id' => ['required', 'integer', 'exists:storage_cabinets,id'],
            'code' => ['required', 'string', 'max:30'],
            'name' => ['required', 'string', 'max:120'],
            'capacity' => ['required', 'integer', 'min:1', 'max:10000'],
        ]);

        $shelf = StorageShelf::create(array_merge($validated, ['code' => strtoupper(trim($validated['code']))]));
        $this->audit->log('storage', 'shelf_created', "Created shelf {$shelf->code}.", $shelf, null, $shelf->toArray(), null, $request->user());

        return back()->with('success', "Shelf {$shelf->code} added.");
    }

    public function storeBox(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('storage.manage_structure'), 403);

        $validated = $request->validate([
            'storage_shelf_id' => ['required', 'integer', 'exists:storage_shelves,id'],
            'code' => ['required', 'string', 'max:30'],
            'name' => ['required', 'string', 'max:120'],
            'capacity' => ['required', 'integer', 'min:1', 'max:5000'],
        ]);

        $box = StorageBox::create(array_merge($validated, ['code' => strtoupper(trim($validated['code']))]));
        $this->audit->log('storage', 'box_created', "Created storage box {$box->code}.", $box, null, $box->toArray(), null, $request->user());

        return back()->with('success', "Box {$box->code} added.");
    }

    public function storeEnvelope(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('storage.manage_structure'), 403);

        $validated = $request->validate([
            'storage_box_id' => ['required', 'integer', 'exists:storage_boxes,id'],
            'code' => ['required', 'string', 'max:40'],
            'label' => ['required', 'string', 'max:120'],
            'capacity' => ['required', 'integer', 'min:1', 'max:10'],
        ]);

        $env = StorageEnvelope::create(array_merge($validated, ['code' => strtoupper(trim($validated['code']))]));
        $this->audit->log('storage', 'envelope_created', "Created security pouch/envelope {$env->code}.", $env, null, $env->toArray(), null, $request->user());

        return back()->with('success', "Envelope/Pouch {$env->code} added.");
    }

    public function assignPassport(Request $request, Passport $passport): RedirectResponse
    {
        abort_unless($request->user()->can('storage.assign'), 403);

        $validated = $request->validate([
            'storage_envelope_id' => ['required', 'integer', 'exists:storage_envelopes,id'],
            'reason' => ['required', 'string', 'max:500'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $envelope = StorageEnvelope::findOrFail($validated['storage_envelope_id']);

        try {
            $location = $this->storageService->assignToEnvelope(
                $passport,
                $envelope,
                $request->user(),
                $validated['reason'],
                $validated['notes'] ?? null
            );
        } catch (DomainException $e) {
            return back()->withErrors(['storage_envelope_id' => $e->getMessage()]);
        }

        return back()->with('success', "Passport {$passport->tracking_number} assigned to physical location {$location->location_code}.");
    }

    public function reconcile(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('storage.reconcile'), 403);

        $validated = $request->validate([
            'storage_room_id' => ['required', 'integer', 'exists:storage_rooms,id'],
            'storage_cabinet_id' => ['nullable', 'integer', 'exists:storage_cabinets,id'],
            'verified_count' => ['required', 'integer', 'min:0'],
            'discrepancy_details' => ['nullable', 'string', 'max:2000'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $rec = $this->storageService->recordReconciliation($validated, $request->user());

        $msg = $rec->discrepancy_count > 0
            ? "Reconciliation {$rec->reconciliation_ref} recorded with {$rec->discrepancy_count} discrepancy(ies) flagged to Command & Audit."
            : "Reconciliation {$rec->reconciliation_ref} passed with zero discrepancies ({$rec->verified_count}/{$rec->expected_count} verified).";

        return back()->with($rec->discrepancy_count > 0 ? 'warning' : 'success', $msg);
    }

    public function availableEnvelopes(Request $request): JsonResponse
    {
        abort_unless($request->user()->can('storage.view'), 403);

        $envelopes = StorageEnvelope::query()
            ->with('box.shelf.cabinet.room')
            ->where('is_active', true)
            ->whereDoesntHave('activeLocation')
            ->when($request->integer('room_id'), function ($q, $roomId) {
                $q->whereHas('box.shelf.cabinet', fn ($cq) => $cq->where('storage_room_id', $roomId));
            })
            ->limit(200)
            ->get()
            ->map(fn (StorageEnvelope $e) => [
                'id' => $e->id,
                'code' => $e->code,
                'full_location' => $e->fullLocationCode(),
            ]);

        return response()->json($envelopes);
    }
}
