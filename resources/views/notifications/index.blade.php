@extends('layouts.app')

@section('title', 'Notifications')
@section('page_title', 'Notifications & Alerts')

@section('content')
    <x-page-header title="Internal Operational Notifications" :subtitle="$unreadCount.' unread alert(s)'">
        <x-slot:actions>
            @if($unreadCount > 0)
                <form method="POST" action="{{ route('notifications.read-all') }}">
                    @csrf
                    <button type="submit" class="btn-nis-secondary">Mark All as Read</button>
                </form>
            @endif
        </x-slot:actions>
    </x-page-header>

    <x-panel title="Alert Inbox" icon="bell" :noPadding="true">
        @if($notifications->isEmpty())
            <x-empty-state icon="bell-off" title="No Notifications" message="Operational alerts for registrations, transfers, approvals, holds, and discrepancies appear here." />
        @else
            <div class="list-group list-group-flush">
                @foreach($notifications as $notif)
                    @php $d = $notif->data; @endphp
                    <div class="list-group-item d-flex flex-column flex-sm-row justify-content-between align-items-start gap-2 {{ $notif->read_at ? '' : 'bg-light' }}">
                        <div>
                            <div class="d-flex align-items-center gap-2 mb-1">
                                <x-status-badge :variant="$d['severity'] ?? 'info'">{{ strtoupper($d['category'] ?? 'SYSTEM') }}</x-status-badge>
                                <span class="fw-bold">{{ $d['title'] ?? 'Notification' }}</span>
                                @if(!$notif->read_at)
                                    <span class="badge bg-success" style="font-size:10px;">NEW</span>
                                @endif
                            </div>
                            <div class="small">{{ $d['message'] ?? '' }}</div>
                            <div class="small text-muted mt-1">{{ $notif->created_at->format('d M Y H:i') }} ({{ $notif->created_at->diffForHumans() }})</div>
                        </div>
                        <form method="POST" action="{{ route('notifications.read', $notif->id) }}" class="flex-shrink-0">
                            @csrf
                            <button type="submit" class="btn-nis-secondary btn-nis-sm">
                                {{ !empty($d['action_url']) ? 'Open & Mark Read' : 'Mark Read' }}
                            </button>
                        </form>
                    </div>
                @endforeach
            </div>
            @if($notifications->hasPages())
                <div class="p-3 border-top">{{ $notifications->links('pagination::bootstrap-5') }}</div>
            @endif
        @endif
    </x-panel>
@endsection
