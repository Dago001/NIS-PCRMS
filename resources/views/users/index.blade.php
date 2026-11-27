@extends('layouts.app')

@section('title', 'User Management')
@section('page_title', 'User Management')

@section('content')
    <x-page-header title="User Management" />

    @can('users.manage')
        @php($rankGroups = $ranks ?? config('nis.ranks', []))
        <x-panel title="Add Officer">
            @php($minLen = $passwordMinLength ?? \App\Support\NisValidation::passwordMinLength())
            <form method="POST" action="{{ route('users.store') }}" class="row g-2" autocomplete="off" data-prevent-double-submit data-password-policy data-min-length="{{ $minLen }}">
                @csrf
                <div class="col-12 col-md-3"><label class="form-label">Full Name *</label><input type="text" name="name" value="{{ old('name') }}" class="form-control" autocomplete="off" required></div>
                <div class="col-6 col-md-2"><label class="form-label">Service Number *</label><input type="text" name="service_number" value="{{ old('service_number') }}" class="form-control nis-mono" required inputmode="numeric" pattern="[0-9]{5}" minlength="5" maxlength="5" autocomplete="off" data-digits-only="5" placeholder="10008"></div>
                <div class="col-6 col-md-3">
                    <label class="form-label">Rank *</label>
                    <select name="rank" class="form-select" required>
                        <option value="">Select Rank</option>
                        @foreach($rankGroups as $cadre => $cadreRanks)
                            <optgroup label="{{ $cadre }}">
                                @foreach($cadreRanks as $rankName)
                                    <option value="{{ $rankName }}" @selected(old('rank') === $rankName)>{{ $rankName }}</option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-4"><label class="form-label">Official Email *</label><input type="email" name="email" value="{{ old('email') }}" class="form-control" autocomplete="off" required></div>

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

                <div class="col-12 col-md-4">
                    <label class="form-label">Initial Password *</label>
                    <input type="password" name="password" class="form-control" required minlength="{{ $minLen }}" autocomplete="new-password" data-policy-input>
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label">Confirm Password *</label>
                    <input type="password" name="password_confirmation" class="form-control" required minlength="{{ $minLen }}" autocomplete="new-password" data-policy-confirm>
                </div>
                <div class="col-12 col-md-4 d-flex align-items-end justify-content-end">
                    <button type="submit" class="btn-nis-primary">Create Officer</button>
                </div>
            </form>
        </x-panel>
    @endcan

    <x-panel :title="'Officers ('.$users->total().')'" :noPadding="true">
        <div class="nis-table-wrap">
            <table class="nis-table">
                <thead>
                <tr>
                    <th>Officer & Service No.</th>
                    <th>Rank / Unit</th>
                    <th>Role</th>
                    <th>Status & MFA</th>
                    <th>Last Login</th>
                    @can('users.manage')<th>Actions</th>@endcan
                </tr>
                </thead>
                <tbody>
                @php($allRankNames = collect($ranks ?? config('nis.ranks', []))->flatten()->all())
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
                                    <input type="hidden" name="department" value="{{ $u->department }}">
                                    <input type="hidden" name="unit" value="{{ $u->unit }}">
                                    <input type="hidden" name="formation_id" value="{{ $u->formation_id }}">
                                    <select name="rank" class="form-select form-select-sm" style="width:190px;" aria-label="Officer Rank">
                                        @if($u->rank && !in_array($u->rank, $allRankNames, true))
                                            <option value="{{ $u->rank }}" selected>{{ $u->rank }}</option>
                                        @endif
                                        @foreach(($ranks ?? config('nis.ranks', [])) as $cadre => $cadreRanks)
                                            <optgroup label="{{ $cadre }}">
                                                @foreach($cadreRanks as $rankName)
                                                    <option value="{{ $rankName }}" @selected($u->rank === $rankName)>{{ $rankName }}</option>
                                                @endforeach
                                            </optgroup>
                                        @endforeach
                                    </select>
                                    <select name="role" class="form-select form-select-sm" style="width:155px;" aria-label="Officer Role">
                                        @foreach($roles as $r)<option value="{{ $r->name }}" @selected($u->primary_role_name === $r->name)>{{ $r->name }}</option>@endforeach
                                    </select>
                                    <select name="account_status" class="form-select form-select-sm" style="width:110px;" aria-label="Account Status">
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
