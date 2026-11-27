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

        $inputs = $request->input('settings', []);
        $changes = [];

        foreach (SystemSetting::all() as $setting) {
            if ($setting->type === 'boolean') {
                $newVal = isset($inputs[$setting->key]) ? '1' : '0';
            } elseif (array_key_exists($setting->key, $inputs)) {
                $newVal = trim((string) $inputs[$setting->key]);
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
