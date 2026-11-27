@props(['icon' => 'inbox', 'title' => 'No records found', 'message' => null])

<div class="text-center py-4 px-3">
    <div class="small fw-semibold" style="color:var(--nis-text-secondary);">{{ $title }}</div>
    @if($message)
        <p class="mb-0 mt-1 small" style="color:var(--nis-text-muted);">{{ $message }}</p>
    @endif
    @if($slot->isNotEmpty())
        <div class="mt-3">{{ $slot }}</div>
    @endif
</div>
