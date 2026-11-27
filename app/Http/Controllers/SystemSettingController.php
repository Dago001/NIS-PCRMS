<?php

namespace App\Http\Controllers;

use App\Models\SystemSetting;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SystemSettingController extends Controller
{
    public function __construct(private readonly AuditService $audit) {}

    public function index(Request $request): View
    {
        abort_unless($request->user()->can('settings.manage'), 403);

        $settings = SystemSetting::query()
            ->with('updatedBy')
            ->orderBy('group')
            ->orderBy('id')
            ->get()
            ->groupBy('group');

        return view('settings.index', [
            'groupedSettings' => $settings,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('settings.manage'), 403);

        $allSettings = SystemSetting::all();
        $integerBounds = [
            'max_login_attempts' => ['min:3', 'max:20'],
            'lockout_minutes' => ['min:1', 'max:1440'],
            'password_min_length' => ['min:6', 'max:64'],
            'password_expiry_days' => ['min:0', 'max:365'],
            'release_approval_levels' => ['min:1', 'max:5'],
            'temporary_issue_default_days' => ['min:1', 'max:365'],
            'backup_retention_days' => ['min:7', 'max:3650'],
            'rpo_target_hours' => ['min:1', 'max:168'],
            'rto_target_hours' => ['min:1', 'max:168'],
        ];

        $rules = ['settings' => ['nullable', 'array']];
        $attributes = [];

        foreach ($allSettings as $setting) {
            $field = "settings.{$setting->key}";
            $attributes[$field] = $setting->label;

            if ($setting->type === 'integer') {
                $bounds = $integerBounds[$setting->key] ?? ['min:0', 'max:100000'];
                $rules[$field] = array_merge(['sometimes', 'required', 'integer'], $bounds);
            } elseif ($setting->type === 'boolean') {
                $rules[$field] = ['nullable', 'boolean'];
            } else {
                $rules[$field] = ['sometimes', 'nullable', 'string', 'max:500'];
            }
        }

        $validated = $request->validate($rules, [], $attributes);
        $inputs = $validated['settings'] ?? [];
        $changes = [];

        foreach ($allSettings as $setting) {
            if ($setting->type === 'boolean') {
                $newVal = ! empty($inputs[$setting->key]) ? '1' : '0';
            } elseif (array_key_exists($setting->key, $inputs)) {
                $newVal = $setting->type === 'integer'
                    ? (string) ((int) $inputs[$setting->key])
                    : trim((string) $inputs[$setting->key]);
            } else {
                continue;
            }

            if ($setting->value !== $newVal) {
                $changes[$setting->key] = ['old' => $setting->value, 'new' => $newVal];
                SystemSetting::setValue($setting->key, $newVal, $request->user()->id);
            }
        }

        if (! empty($changes)) {
            $this->audit->log(
                category: 'system',
                action: 'settings_updated',
                description: "Administrator {$request->user()->display_identity} updated ".count($changes).' system setting(s).',
                newValues: $changes,
                actor: $request->user()
            );
        }

        return back()->with('success', 'System governance settings updated successfully.');
    }
}
