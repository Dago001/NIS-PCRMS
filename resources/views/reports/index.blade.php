@extends('layouts.app')

@section('title', 'Reports and Analytics')
@section('page_title', 'Reports and Analytics')

@section('content')
    <x-page-header
        title="Institutional Reports & Operational Analytics"
        subtitle="Generate official DFU reports with date, officer, country, and status filters. All sensitive exports are recorded in the audit ledger."
    >
        <x-slot:actions>
            @can('reports.export')
                @php $exportQuery = request()->query(); @endphp
                <a href="{{ route('reports.export', array_merge(['format' => 'pdf'], $exportQuery)) }}" class="btn-nis-primary">
                    <i data-lucide="file-text" style="width:15px;height:15px;"></i>
                    <span>Export PDF</span>
                </a>
                <a href="{{ route('reports.export', array_merge(['format' => 'xlsx'], $exportQuery)) }}" class="btn-nis-secondary">
                    <i data-lucide="file-spreadsheet" style="width:15px;height:15px;"></i>
                    <span>Export Excel</span>
                </a>
                <a href="{{ route('reports.export', array_merge(['format' => 'csv'], $exportQuery)) }}" class="btn-nis-secondary">
                    <i data-lucide="download" style="width:15px;height:15px;"></i>
                    <span>Export CSV</span>
                </a>
            @endcan
        </x-slot:actions>
    </x-page-header>

    <x-panel title="Report Selection & Filter Parameters" icon="sliders-horizontal">
        <form method="GET" action="{{ route('reports.index') }}" class="row g-2">
            <div class="col-12 col-md-4">
                <label class="form-label">Report Type</label>
                <select name="report_type" class="form-select">
                    @foreach($reportTypes as $key => $label)
                        <option value="{{ $key }}" @selected($selectedType === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label">Date From</label>
                <input type="date" name="date_from" value="{{ request('date_from') }}" class="form-control">
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label">Date To</label>
                <input type="date" name="date_to" value="{{ request('date_to') }}" class="form-control">
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label">Country Filter</label>
                <select name="country_id" class="form-select">
                    <option value="">All Countries</option>
                    @foreach($countries as $c)
                        <option value="{{ $c->id }}" @selected((string) request('country_id') === (string) $c->id)>{{ $c->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label">Officer Filter</label>
                <select name="officer_id" class="form-select">
                    <option value="">All Officers</option>
                    @foreach($officers as $o)
                        <option value="{{ $o->id }}" @selected((string) request('officer_id') === (string) $o->id)>{{ $o->service_number }} — {{ $o->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-3">
                <label class="form-label">Operational Status</label>
                <select name="status" class="form-select">
                    <option value="">All Statuses</option>
                    @foreach($statuses as $k => $v)
                        <option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-9 d-flex align-items-end justify-content-end gap-2">
                <a href="{{ route('reports.index') }}" class="btn-nis-secondary">Reset</a>
                <button type="submit" class="btn-nis-primary">Generate Report</button>
            </div>
        </form>
    </x-panel>

    <x-panel :title="$reportTitle.' ('.count($rows).' rows | Total Count: '.($summary['total_records'] ?? count($rows)).')'" icon="bar-chart-3" :noPadding="true">
        @if(empty($rows))
            <x-empty-state icon="bar-chart-3" title="No Matching Records" message="No database records matched the selected report type and filters." />
        @else
            <div class="nis-table-wrap">
                <table class="nis-table">
                    <thead>
                    <tr>
                        @foreach($headings as $h)
                            <th>{{ $h }}</th>
                        @endforeach
                    </tr>
                    </thead>
                    <tbody>
                    @foreach($rows as $row)
                        <tr>
                            @foreach($row as $cell)
                                <td class="small">{{ $cell ?? '—' }}</td>
                            @endforeach
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-panel>
@endsection
