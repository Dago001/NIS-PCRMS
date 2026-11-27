@props(['icon' => 'inbox', 'title' => 'No records found', 'message' => 'No operational records match your current criteria.'])

<div class="text-center py-5 px-3">
    <div class="d-inline-flex align-items-center justify-content-center mb-3" style="width:44px;height:44px;border-radius:6px;background:var(--nis-bg);border:1px solid var(--nis-border);color:var(--nis-text-muted);">
        <i data-lucide="{{ $icon }}" style="width:20px;height:20px;"></i>
    </div>
    <h3 class="h6 fw-bold mb-1" style="color:var(--nis-charcoal);">{{ $title }}</h3>
    <p class="mb-0 small" style="color:var(--nis-text-secondary);">{{ $message }}</p>
    @if($slot->isNotEmpty())
        <div class="mt-3">{{ $slot }}</div>
    @endif
</div>
