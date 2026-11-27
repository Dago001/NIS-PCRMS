<?php

namespace App\Http\Middleware;

use App\Services\AuditService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * Application-Layer Web Application Firewall (WAF) & Intrusion Detection Middleware.
 *
 * Complements native PDO prepared statements, Eloquent parameter binding, CSRF protection,
 * Blade auto-escaping, and strict Form Request validation by actively detecting and blocking
 * SQL injection probes, XSS script injections, null-byte injections, and path traversal attacks.
 */
class ThreatProtectionMiddleware
{
    /**
     * Sensitive fields excluded from signature inspection (e.g. passwords may legitimately contain symbols).
     *
     * @var array<int, string>
     */
    private const EXCLUDED_FIELDS = [
        '_token',
        '_method',
        'password',
        'password_confirmation',
        'current_password',
        'temporary_password',
    ];

    /**
     * High-confidence attack signatures tuned to avoid false positives on legitimate narratives.
     *
     * @var array<string, string>
     */
    private const THREAT_PATTERNS = [
        'null_byte' => '/\x00|%00/i',
        'path_traversal' => '/(?:\.\.[\/\\\\]|%2e%2e[\/\\\\]|\/etc\/passwd|\/proc\/self|win\.ini)/i',
        'sqli_union_select' => '/\bunion\b(?:\s+all)?\s+\bselect\b/i',
        'sqli_stacked_ddl' => '/;\s*(?:drop|alter|truncate|create|grant|revoke|exec|execute)\s+(?:table|database|user|trigger|procedure|function)/i',
        'sqli_boolean_tautology' => '/(?:\'|")\s*(?:or|and)\s+(?:\d+\s*=\s*\d+|\'[^\']*\'\s*=\s*\'[^\']*\'|"[^"]*"\s*=\s*"[^"]*"|true\b)/i',
        'sqli_time_blind' => '/\b(?:sleep|benchmark|pg_sleep|waitfor\s+delay)\s*\(/i',
        'sqli_metadata_probe' => '/\b(?:information_schema|mysql\.user|sqlite_master|load_file|into\s+(?:out|dump)file)\b/i',
        'sqli_comment_bypass' => '/(?:\'|")\s*(?:--|#|\/\*)\s*/',
        'xss_script_tag' => '/<\s*\/?\s*(?:script|iframe|object|embed|applet)\b/i',
        'xss_event_handler' => '/<\s*[a-z][^>]*\bon(?:error|load|click|mouseover|focus|blur|submit|input)\s*=/i',
        'xss_js_uri' => '/\b(?:javascript|vbscript)\s*:/i',
    ];

    public function __construct(private readonly AuditService $audit) {}

    public function handle(Request $request, Closure $next): Response
    {
        $rawUri = rawurldecode($request->getRequestUri());
        if ($matchedRule = $this->detectThreat($rawUri)) {
            return $this->blockRequest($request, $matchedRule, 'request_uri');
        }

        // Inspect query string and non-file request parameters recursively
        $inputs = $request->except(self::EXCLUDED_FIELDS);
        if ($match = $this->scanArray($inputs)) {
            return $this->blockRequest($request, $match['rule'], $match['field']);
        }

        return $next($request);
    }

    /**
     * @param  array<mixed>  $data
     * @return array{rule: string, field: string}|null
     */
    private function scanArray(array $data, string $prefix = ''): ?array
    {
        foreach ($data as $key => $value) {
            $fieldPath = $prefix === '' ? (string) $key : "{$prefix}.{$key}";

            if (in_array((string) $key, self::EXCLUDED_FIELDS, true)) {
                continue;
            }

            if (is_array($value)) {
                $nested = $this->scanArray($value, $fieldPath);
                if ($nested !== null) {
                    return $nested;
                }
            } elseif (is_string($value) && $value !== '') {
                if ($rule = $this->detectThreat($value)) {
                    return ['rule' => $rule, 'field' => $fieldPath];
                }
            }
        }

        return null;
    }

    private function detectThreat(string $value): ?string
    {
        foreach (self::THREAT_PATTERNS as $rule => $pattern) {
            if (preg_match($pattern, $value) === 1) {
                return $rule;
            }
        }

        return null;
    }

    private function blockRequest(Request $request, string $rule, string $field): Response
    {
        Log::warning('NIS-PCRMS WAF blocked suspicious request payload.', [
            'rule' => $rule,
            'field' => $field,
            'ip' => $request->ip(),
            'method' => $request->method(),
            'path' => $request->path(),
            'user_id' => $request->user()?->id,
        ]);

        try {
            $this->audit->log(
                category: 'security',
                action: 'intrusion_attempt_blocked',
                description: "Blocked suspected attack payload ({$rule}) in '{$field}' from IP {$request->ip()}.",
                metadata: [
                    'rule' => $rule,
                    'field' => $field,
                    'ip' => $request->ip(),
                    'method' => $request->method(),
                    'path' => $request->path(),
                ],
                actor: $request->user()
            );
        } catch (\Throwable) {
            // Never allow logging failures to bypass request blocking
        }

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'message' => 'Request rejected by NIS-PCRMS security protection.',
            ], 403);
        }

        abort(403, 'Request rejected by NIS-PCRMS security protection.');
    }
}
