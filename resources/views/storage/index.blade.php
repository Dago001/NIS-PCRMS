@extends('layouts.app')

@section('title', 'Physical Storage Management')
@section('page_title', 'Physical Storage Management')

@section('content')
    <x-page-header
        title="Physical Vault Storage Hierarchy"
        subtitle="Room → Cabinet → Shelf → Box → Envelope/Pouch. Every stored passport has one unique active physical location."
    />

    <ul class="nav nis-tabs" role="tablist">
        <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tab-vault-tree" type="button">Vault Hierarchy ({{ $rooms->count() }} Rooms)</button></li>
        <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-active-slots" type="button">Active Assignments ({{ $activeAssignments->total() }})</button></li>
        <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-reconcile" type="button">Inventory Reconciliation</button></li>
        @can('storage.manage_structure')
            <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-manage-nodes" type="button">Add Storage Units</button></li>
        @endcan
    </ul>

    <div class="tab-content">
        {{-- TAB 1: Hierarchical Tree --}}
        <div class="tab-pane fade show active" id="tab-vault-tree">
            @foreach($rooms as $room)
                <x-panel :title="$room->code.' — '.$room->name" icon="archive">
                    <x-slot:headerActions>
                        <span class="small text-muted">Custodian: {{ $room->custodian?->name ?? 'DFU Vault Pool' }}</span>
                        <x-status-badge variant="success">{{ $room->active_locations_count }} / {{ $room->capacity }} Occupied</x-status-badge>
                    </x-slot:headerActions>

                    <div class="row g-3">
                        @foreach($room->cabinets as $cab)
                            <div class="col-12 col-lg-6">
                                <div class="p-3 border rounded" style="background:var(--nis-surface-subtle);">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <div class="fw-bold"><span class="nis-mono text-success">{{ $cab->code }}</span> — {{ $cab->name }}</div>
                                        <x-status-badge variant="neutral">{{ $cab->active_locations_count }} / {{ $cab->capacity }}</x-status-badge>
                                    </div>
                                    @foreach($cab->shelves as $shf)
                                        <div class="nis-tree-level">
                                            <div class="small fw-semibold mb-1">{{ $shf->code }} — {{ $shf->name }} ({{ $shf->active_locations_count }} stored)</div>
                                            @foreach($shf->boxes as $box)
                                                <div class="nis-tree-level">
                                                    <div class="small text-muted mb-1">{{ $box->code }} — {{ $box->name }}</div>
                                                    <div class="d-flex flex-wrap gap-1 mt-1">
                                                        @foreach($box->envelopes as $env)
                                                            @if($env->activeLocation)
                                                                <a href="{{ route('passports.show', $env->activeLocation->passport) }}" class="nis-badge nis-badge-success text-decoration-none" title="Occupied by {{ $env->activeLocation->passport->tracking_number }}">
                                                                    {{ $env->code }}: {{ $env->activeLocation->passport->tracking_number }}
                                                                </a>
                                                            @else
                                                                <span class="nis-badge nis-badge-neutral">{{ $env->code }} (Vacant)</span>
                                                            @endif
                                                        @endforeach
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                </x-panel>
            @endforeach
        </div>

        {{-- TAB 2: Active Physical Assignments --}}
        <div class="tab-pane fade" id="tab-active-slots">
            <x-panel title="Passports Currently Stored in Vault" icon="list" :noPadding="true">
                <div class="nis-table-wrap">
                    <table class="nis-table">
                        <thead>
                        <tr>
                            <th>Location Path</th>
                            <th>Tracking Ref</th>
                            <th>Passport No.</th>
                            <th>Holder</th>
                            <th>Assigned By & Date</th>
                            <th class="text-end">Action</th>
                        </tr>
                        </thead>
                        <tbody>
                        @forelse($activeAssignments as $loc)
                            <tr>
                                <td class="nis-mono fw-semibold">{{ $loc->location_code }}</td>
                                <td class="nis-mono fw-bold">{{ $loc->passport->tracking_number }}</td>
                                <td class="nis-mono">{{ $loc->passport->passport_number_masked }}</td>
                                <td>{{ $loc->passport->holder?->full_name }}</td>
                                <td class="small">{{ $loc->assignedBy?->service_number }} • {{ $loc->assigned_at?->format('d M Y H:i') }}</td>
                                <td class="text-end"><a href="{{ route('passports.show', $loc->passport) }}" class="btn-nis-secondary btn-nis-sm">Dossier</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-4">No active storage assignments found.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
                @if($activeAssignments->hasPages())
                    <div class="p-3 border-top">{{ $activeAssignments->links('pagination::bootstrap-5') }}</div>
                @endif
            </x-panel>
        </div>

        {{-- TAB 3: Inventory Reconciliation --}}
        <div class="tab-pane fade" id="tab-reconcile">
            @can('storage.reconcile')
                <x-panel title="Record Physical Vault Reconciliation Audit" icon="clipboard-list">
                    <form method="POST" action="{{ route('storage.reconcile') }}" class="row g-3">
                        @csrf
                        <div class="col-12 col-md-4">
                            <label class="form-label">Vault Room <span class="text-danger">*</span></label>
                            <select name="storage_room_id" class="form-select" required>
                                @foreach($rooms as $room)
                                    <option value="{{ $room->id }}">{{ $room->code }} — {{ $room->name }} (System Count: {{ $room->active_locations_count }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12 col-md-3">
                            <label class="form-label">Physical Count Verified <span class="text-danger">*</span></label>
                            <input type="number" name="verified_count" min="0" step="1" inputmode="numeric" data-integer-only class="form-control" required>
                        </div>
                        <div class="col-12 col-md-5">
                            <label class="form-label">Discrepancy Details / Audit Notes</label>
                            <input type="text" name="discrepancy_details" class="form-control" placeholder="Describe any missing or unlogged items...">
                        </div>
                        <div class="col-12 d-flex justify-content-end">
                            <button type="submit" class="btn-nis-primary">Submit Reconciliation Audit</button>
                        </div>
                    </form>
                </x-panel>
            @endcan

            <x-panel title="Reconciliation Audit History" icon="history" :noPadding="true">
                <div class="nis-table-wrap">
                    <table class="nis-table">
                        <thead><tr><th>Audit Ref</th><th>Room</th><th>Expected</th><th>Verified</th><th>Discrepancies</th><th>Conducted By</th><th>Status</th></tr></thead>
                        <tbody>
                        @forelse($reconciliations as $rec)
                            <tr>
                                <td class="nis-mono fw-semibold">{{ $rec->reconciliation_ref }}</td>
                                <td>{{ $rec->room?->code }}</td>
                                <td>{{ $rec->expected_count }}</td>
                                <td>{{ $rec->verified_count }}</td>
                                <td class="fw-bold {{ $rec->discrepancy_count > 0 ? 'text-danger' : 'text-success' }}">{{ $rec->discrepancy_count }}</td>
                                <td class="small">{{ $rec->conductor?->display_identity }}<br>{{ $rec->conducted_at?->format('d M Y H:i') }}</td>
                                <td><x-status-badge :variant="$rec->discrepancy_count > 0 ? 'danger' : 'success'">{{ strtoupper(str_replace('_', ' ', $rec->status)) }}</x-status-badge></td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center text-muted py-4">No reconciliation audits recorded yet.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </x-panel>
        </div>

        {{-- TAB 4: Manage Storage Hierarchy Nodes --}}
        @can('storage.manage_structure')
            <div class="tab-pane fade" id="tab-manage-nodes">
                <div class="row g-3">
                    <div class="col-12 col-md-6">
                        <x-panel title="Add Storage Room" icon="plus-square">
                            <form method="POST" action="{{ route('storage.rooms.store') }}" class="row g-2">
                                @csrf
                                <div class="col-4"><label class="form-label">Code</label><input type="text" name="code" class="form-control nis-mono" required placeholder="RM-C"></div>
                                <div class="col-8"><label class="form-label">Room Name</label><input type="text" name="name" class="form-control" required placeholder="Vault Room C"></div>
                                <div class="col-6"><label class="form-label">Building</label><input type="text" name="building" class="form-control"></div>
                                <div class="col-3"><label class="form-label">Floor</label><input type="text" name="floor" class="form-control"></div>
                                <div class="col-3"><label class="form-label">Capacity</label><input type="number" name="capacity" value="1000" min="1" max="100000" step="1" inputmode="numeric" data-integer-only class="form-control" required></div>
                                <div class="col-12"><label class="form-label">Responsible Custodian</label>
                                    <select name="custodian_id" class="form-select"><option value="">Unassigned</option>@foreach($officers as $o)<option value="{{ $o->id }}">{{ $o->display_identity }}</option>@endforeach</select>
                                </div>
                                <div class="col-12"><button type="submit" class="btn-nis-primary btn-nis-sm">Create Room</button></div>
                            </form>
                        </x-panel>
                    </div>
                    <div class="col-12 col-md-6">
                        <x-panel title="Add Cabinet to Room" icon="plus-square">
                            <form method="POST" action="{{ route('storage.cabinets.store') }}" class="row g-2">
                                @csrf
                                <div class="col-12"><label class="form-label">Parent Room</label>
                                    <select name="storage_room_id" class="form-select" required>@foreach($rooms as $r)<option value="{{ $r->id }}">{{ $r->code }} — {{ $r->name }}</option>@endforeach</select>
                                </div>
                                <div class="col-4"><label class="form-label">Code</label><input type="text" name="code" class="form-control nis-mono" required placeholder="CAB-04"></div>
                                <div class="col-5"><label class="form-label">Name</label><input type="text" name="name" class="form-control" required placeholder="Cabinet 04"></div>
                                <div class="col-3"><label class="form-label">Capacity</label><input type="number" name="capacity" value="250" min="1" max="50000" step="1" inputmode="numeric" data-integer-only class="form-control" required></div>
                                <div class="col-12"><button type="submit" class="btn-nis-primary btn-nis-sm">Add Cabinet</button></div>
                            </form>
                        </x-panel>
                    </div>
                    <div class="col-12 col-md-4">
                        <x-panel title="Add Shelf to Cabinet" icon="plus-square">
                            <form method="POST" action="{{ route('storage.shelves.store') }}" class="row g-2">
                                @csrf
                                <div class="col-12"><label class="form-label">Parent Cabinet</label>
                                    <select name="storage_cabinet_id" class="form-select" required>
                                        @foreach($rooms as $r)@foreach($r->cabinets as $c)<option value="{{ $c->id }}">{{ $r->code }} → {{ $c->code }}</option>@endforeach @endforeach
                                    </select>
                                </div>
                                <div class="col-5"><label class="form-label">Code</label><input type="text" name="code" class="form-control nis-mono" required placeholder="SHF-03"></div>
                                <div class="col-7"><label class="form-label">Name</label><input type="text" name="name" class="form-control" required placeholder="Shelf 03"></div>
                                <input type="hidden" name="capacity" value="100">
                                <div class="col-12"><button type="submit" class="btn-nis-primary btn-nis-sm">Add Shelf</button></div>
                            </form>
                        </x-panel>
                    </div>
                    <div class="col-12 col-md-4">
                        <x-panel title="Add Box to Shelf" icon="plus-square">
                            <form method="POST" action="{{ route('storage.boxes.store') }}" class="row g-2">
                                @csrf
                                <div class="col-12"><label class="form-label">Parent Shelf</label>
                                    <select name="storage_shelf_id" class="form-select" required>
                                        @foreach($rooms as $r)@foreach($r->cabinets as $c)@foreach($c->shelves as $s)<option value="{{ $s->id }}">{{ $r->code }} → {{ $c->code }} → {{ $s->code }}</option>@endforeach @endforeach @endforeach
                                    </select>
                                </div>
                                <div class="col-5"><label class="form-label">Code</label><input type="text" name="code" class="form-control nis-mono" required placeholder="BOX-003"></div>
                                <div class="col-7"><label class="form-label">Name</label><input type="text" name="name" class="form-control" required placeholder="Box 003"></div>
                                <input type="hidden" name="capacity" value="25">
                                <div class="col-12"><button type="submit" class="btn-nis-primary btn-nis-sm">Add Box</button></div>
                            </form>
                        </x-panel>
                    </div>
                    <div class="col-12 col-md-4">
                        <x-panel title="Add Envelope / Pouch to Box" icon="plus-square">
                            <form method="POST" action="{{ route('storage.envelopes.store') }}" class="row g-2">
                                @csrf
                                <div class="col-12"><label class="form-label">Parent Box</label>
                                    <select name="storage_box_id" class="form-select" required>
                                        @foreach($rooms as $r)@foreach($r->cabinets as $c)@foreach($c->shelves as $s)@foreach($s->boxes as $b)<option value="{{ $b->id }}">{{ $r->code }}→{{ $c->code }}→{{ $s->code }}→{{ $b->code }}</option>@endforeach @endforeach @endforeach @endforeach
                                    </select>
                                </div>
                                <div class="col-5"><label class="form-label">Code</label><input type="text" name="code" class="form-control nis-mono" required placeholder="PCH-0026"></div>
                                <div class="col-7"><label class="form-label">Label</label><input type="text" name="label" class="form-control" required placeholder="Pouch 0026"></div>
                                <input type="hidden" name="capacity" value="1">
                                <div class="col-12"><button type="submit" class="btn-nis-primary btn-nis-sm">Add Envelope</button></div>
                            </form>
                        </x-panel>
                    </div>
                </div>
            </div>
        @endcan
    </div>
@endsection
