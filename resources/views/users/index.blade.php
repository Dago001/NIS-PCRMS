@extends('layouts.app')

@section('title', 'Officer & User Management')
@section('page_title', 'User & Officer Management')

@section('content')
    <x-page-header
        title="Officer Accounts & RBAC Governance"
        subtitle="Individual accountable officer accounts only. Shared accounts are prohibited. Enforce least-privilege role assignments."
    />

    @can('users.manage')
        <x-panel title="Provision New Individual Officer Account" icon="user-plus">
            <form method="POST" action="{{ route('users.store') }}" class="row g-2" data-prevent-double-submit>
                @csrf
                <div class="col-12 col-md-3"><label class="form-label">Full Name *</label><input type="text" name="name" value="{{ old('name') }}" class="form-control" required></div>
                <div class="col-6 col-md-2"><label class="form-label">Service Number *</label><input type="text" name="service_number" value="{{ old('service_number') }}" class="form-control nis-mono" required placeholder="NIS/DFU/0020"></div>
                <div class="col-6 col-md-3"><label class="form-label">Rank *</label><input type="text" name="rank" value="{{ old('rank', 'Superintendent of Immigration') }}" class="form-control" required></div>
                <div class="col-12 col-md-4"><label class="form-label">Official Email *</label><input type="email" name="email" value="{{ old('email') }}" class="form-control" required></div>

                <div class="col-6 col-md-3"><label class="form-label">Department *</label><input type="text" name="department" value="{{ old('department', 'Investigation & Compliance') }}" class="form-control" required></div>
                <div class="col-6 col-md-3"><label class="form-label">Unit *</label><input type="text" name="unit" value="{{ old('unit', 'Document Fraud Unit') }}" class="form-control" required></div>
                <div class="col-6 col-md-3"><label class="form-label">NIS Formation</label>
                    <select name="formation_id" class="form-select">
                        <option value="">Select Formation</option>
                        @foreach($formations as $f)<option value="{{ $f->id }}">{{ $f->name }}</option>@endforeach
                    </select>
                </div>
                <div class="col-6 col-md-3"><label class="form-label">Assigned Role *</label>
                    <select name="role" class="form-select" required>
                        @foreach($roles as $r)<option value="{{ $r->name }}">{{ $r->name }}</option>@endforeach
                    </select>
                </div>

                <div class="col-12 col-md-4"><label class="form-label">Initial Strong Password (12+ chars) *</label><input type="password" name="password" class="form-control" required></div>
                <div class="col-12 col-md-4"><label class="form-label">Confirm Password *</label><input type="password" name="password_confirmation" class="form-control" required></div>
                <div class="col-12 col-md-4 d-flex align-items-end justify-content-between gap-2">
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="checkbox" id="must_change_password" name="must_change_password" value="1" checked>
                        <label class="form-check-label small" for="must_change_password">Require change on login</label>
                    </div>
                    <button type="submit" class="btn-nis-primary">Create Officer</button>
                </div>
            </form>
        </x-panel>
    @endcan

    <x-panel :title="'Registered NIS Officers ('.$users->total().')'" icon="users" :noPadding="true">
        <div class="nis-table-wrap">
            <table class="nis-table">
                <thead>
                <tr>
                    <th>Officer & Service No.</th>
                    <th>Rank / Unit</th>
                    <th>Assigned Role</th>
                    <th>Status & MFA</th>
                    <th>Last Login</th>
                    @can('users.manage')<th>Governance Update</th>@endcan
                </tr>
                </thead>
                <tbody>
                @foreach($users as $u)
                    <tr>
                        <td>
                            <div class="fw-semibold">{{ $u->name }}</div>
                            <div class="nis-mono small text-success">{{ $u->service_number }}</div>
                            <div class="small text-muted">{{ $u->email }}</div>
                        </td>
                        <td class="small">{{ $u->rank }}<br><span class="text-muted">{{ $u->unit }}</span></td>
                        <td><x-status-badge variant="info">{{ $u->primary_role_name }}</x-status-badge></td>
                        <td>
                            <x-status-badge :variant="$u->account_status === 'active' ? 'success' : 'danger'">{{ strtoupper($u->account_status) }}</x-status-badge>
                            <div class="small text-muted mt-1">MFA: {{ $u->mfa_enabled ? 'Enabled' : 'Not Enrolled' }}</div>
                        </td>
                        <td class="small text-muted">
                            {{ $u->last_login_at?->format('d M Y H:i') ?? 'Never' }}
                            @if($u->last_login_ip)<div class="nis-mono">{{ $u->last_login_ip }}</div>@endif
                        </td>
                        @can('users.manage')
                            <td>
                                <form method="POST" action="{{ route('users.update', $u) }}" class="d-flex flex-wrap gap-1 align-items-center">
                                    @csrf @method('PUT')
                                    <input type="hidden" name="rank" value="{{ $u->rank }}">
                                    <input type="hidden" name="department" value="{{ $u->department }}">
                                    <input type="hidden" name="unit" value="{{ $u->unit }}">
                                    <input type="hidden" name="formation_id" value="{{ $u->formation_id }}">
                                    <select name="role" class="form-select form-select-sm" style="width:155px;">
                                        @foreach($roles as $r)<option value="{{ $r->name }}" @selected($u->primary_role_name === $r->name)>{{ $r->name }}</option>@endforeach
                                    </select>
                                    <select name="account_status" class="form-select form-select-sm" style="width:110px;">
                                        @foreach(['active', 'inactive', 'suspended', 'locked'] as $st)<option value="{{ $st }}" @selected($u->account_status === $st)>{{ ucfirst($st) }}</option>@endforeach
                                    </select>
                                    <button type="submit" class="btn-nis-secondary btn-nis-sm">Save</button>
                                </form>
                            </td>
                        @endcan
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        @if($users->hasPages())
            <div class="p-3 border-top">{{ $users->links('pagination::bootstrap-5') }}</div>
        @endif
    </x-panel>
@endsection
