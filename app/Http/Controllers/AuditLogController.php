<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\DocumentAccessLog;
use App\Models\LoginHistory;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function __construct(private readonly AuditService $audit) {}

    public function index(Request $request): View
    {
        abort_unless($request->user()->can('audit.view'), 403);

        $logs = AuditLog::query()
            ->when($request->input('category'), fn ($q, $c) => $q->where('category', $c))
            ->when($request->input('action'), fn ($q, $a) => $q->where('action', 'like', "%{$a}%"))
            ->when($request->input('actor'), fn ($q, $actor) => $q->where(fn ($sub) => $sub->where('actor_service_number', 'like', "%{$actor}%")->orWhere('actor_name', 'like', "%{$actor}%")))
            ->when($request->input('date_from'), fn ($q, $d) => $q->whereDate('occurred_at', '>=', $d))
            ->when($request->input('date_to'), fn ($q, $d) => $q->whereDate('occurred_at', '<=', $d))
            ->when($request->input('q'), fn ($q, $s) => $q->where('description', 'like', "%{$s}%"))
            ->latest('sequence_number')
            ->paginate(25)
            ->withQueryString();

        $loginHistories = LoginHistory::query()
            ->with('user')
            ->latest('occurred_at')
            ->limit(20)
            ->get();

        $docAccessLogs = DocumentAccessLog::query()
            ->with(['user', 'passport'])
            ->latest('accessed_at')
            ->limit(20)
            ->get();

        return view('audit.index', [
            'logs' => $logs,
            'loginHistories' => $loginHistories,
            'docAccessLogs' => $docAccessLogs,
            'categories' => ['auth', 'security', 'passport', 'storage', 'custody', 'investigation', 'release', 'document', 'report', 'user', 'system'],
            'chainResult' => $request->session()->get('audit_chain_result'),
        ]);
    }

    public function verifyChain(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('audit.verify'), 403);

        $result = $this->audit->verifyChain();

        $this->audit->log(
            category: 'system',
            action: 'audit_chain_verified',
            description: $result['valid']
                ? "Audit chain verification PASSED across {$result['checked']} records."
                : "Audit chain verification FAILED at sequence #{$result['broken_sequence']}: {$result['reason']}",
            metadata: $result,
            actor: $request->user()
        );

        return back()
            ->with('audit_chain_result', $result)
            ->with($result['valid'] ? 'success' : 'error', $result['valid']
                ? "Cryptographic hash chain verified intact across {$result['checked']} immutable audit entries."
                : "INTEGRITY ALERT: Hash chain broken at sequence #{$result['broken_sequence']} ({$result['reason']}).");
    }
}
