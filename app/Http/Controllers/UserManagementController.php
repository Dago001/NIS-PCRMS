<?php

namespace App\Http\Controllers;

use App\Models\Formation;
use App\Models\User;
use App\Services\AuditService;
use App\Support\NisValidation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

class UserManagementController extends Controller
{
    public function __construct(private readonly AuditService $audit) {}

    private function flatRanks(): array
    {
        return collect(config('nis.ranks', []))->flatten()->values()->all();
    }

    public function index(Request $request): View
    {
        abort_unless($request->user()->can('users.view'), 403);

        $users = User::query()
            ->with(['roles', 'formation'])
            ->when($request->input('q'), function ($q, $s) {
                $q->where(function ($sub) use ($s) {
                    $sub->where('name', 'like', "%{$s}%")
                        ->orWhere('service_number', 'like', "%{$s}%")
                        ->orWhere('email', 'like', "%{$s}%");
                });
            })
            ->when($request->input('status'), fn ($q, $s) => $q->where('account_status', $s))
            ->when($request->input('role'), fn ($q, $r) => $q->role($r))
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('users.index', [
            'users' => $users,
            'roles' => Role::orderBy('name')->get(),
            'formations' => Formation::where('is_active', true)->orderBy('name')->get(),
            'ranks' => config('nis.ranks', []),
            'passwordMinLength' => NisValidation::passwordMinLength(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('users.manage'), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'service_number' => NisValidation::nisNumberRules(required: true, unique: true),
            'rank' => ['required', 'string', 'max:80', Rule::in($this->flatRanks())],
            'department' => ['required', 'string', 'max:120'],
            'unit' => ['required', 'string', 'max:120'],
            'formation_id' => ['nullable', 'integer', 'exists:formations,id'],
            'email' => ['required', 'email', 'max:160', 'unique:users,email'],
            'role' => ['required', 'string', 'exists:roles,name'],
            'password' => NisValidation::passwordRules(confirmed: true),
            'must_change_password' => ['nullable', 'boolean'],
        ], NisValidation::messages());

        if ($validated['role'] === 'Super Admin' && ! $request->user()->hasRole('Super Admin')) {
            return back()->withErrors(['role' => 'Only a Super Admin can assign the Super Admin role.']);
        }

        $officer = User::create([
            'name' => trim($validated['name']),
            'service_number' => trim($validated['service_number']),
            'rank' => trim($validated['rank']),
            'department' => trim($validated['department']),
            'unit' => trim($validated['unit']),
            'formation_id' => $validated['formation_id'] ?? null,
            'email' => strtolower(trim($validated['email'])),
            'password' => Hash::make($validated['password']),
            'account_status' => 'active',
            'email_verified_at' => now(),
            'password_changed_at' => now(),
            // All first-time logins must change their initial password and enrol Google Authenticator
            'must_change_password' => true,
            'created_by' => $request->user()->id,
        ]);

        $officer->syncRoles([$validated['role']]);

        $this->audit->log(
            category: 'user',
            action: 'officer_created',
            description: "Created officer account {$officer->display_identity} assigned role '{$validated['role']}'.",
            auditable: $officer,
            newValues: [
                'service_number' => $officer->service_number,
                'rank' => $officer->rank,
                'role' => $validated['role'],
                'account_status' => 'active',
            ],
            actor: $request->user()
        );

        return back()->with('success', "Officer account {$officer->display_identity} created successfully. First login will require password change and Google Authenticator setup.");
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        abort_unless($request->user()->can('users.manage'), 403);

        $allowedRanks = array_values(array_unique(array_merge($this->flatRanks(), [$user->rank])));

        $validated = $request->validate([
            'rank' => ['required', 'string', 'max:80', Rule::in($allowedRanks)],
            'department' => ['required', 'string', 'max:120'],
            'unit' => ['required', 'string', 'max:120'],
            'formation_id' => ['nullable', 'integer', 'exists:formations,id'],
            'role' => ['required', 'string', 'exists:roles,name'],
            'account_status' => ['required', 'in:active,inactive,suspended,locked'],
        ]);

        if (($user->hasRole('Super Admin') || $validated['role'] === 'Super Admin') && ! $request->user()->hasRole('Super Admin')) {
            abort(403, 'Only a Super Admin can modify or assign Super Admin accounts.');
        }

        if ($user->id === $request->user()->id) {
            if ($validated['account_status'] !== 'active') {
                return back()->withErrors(['account_status' => 'You cannot deactivate or suspend your own active administrator account.']);
            }
            if ($validated['role'] !== $user->primary_role_name) {
                return back()->withErrors(['role' => 'You cannot downgrade or change your own active role.']);
            }
        }

        $old = [
            'rank' => $user->rank,
            'role' => $user->primary_role_name,
            'account_status' => $user->account_status,
        ];

        $updates = [
            'rank' => trim($validated['rank']),
            'department' => trim($validated['department']),
            'unit' => trim($validated['unit']),
            'formation_id' => $validated['formation_id'] ?? null,
            'account_status' => $validated['account_status'],
        ];

        if ($validated['account_status'] === 'active') {
            $updates['failed_login_attempts'] = 0;
            $updates['locked_until'] = null;
        }

        $user->update($updates);
        $user->syncRoles([$validated['role']]);

        $this->audit->log(
            category: 'user',
            action: 'officer_updated',
            description: "Updated officer account {$user->display_identity} (Status: {$validated['account_status']}, Role: {$validated['role']}).",
            auditable: $user,
            oldValues: $old,
            newValues: ['rank' => $validated['rank'], 'role' => $validated['role'], 'account_status' => $validated['account_status']],
            actor: $request->user()
        );

        return back()->with('success', "Officer {$user->display_identity} updated.");
    }

    public function forcePasswordReset(Request $request, User $user): RedirectResponse
    {
        abort_unless($request->user()->can('users.manage'), 403);

        if ($user->hasRole('Super Admin') && ! $request->user()->hasRole('Super Admin')) {
            abort(403, 'Only a Super Admin can reset a Super Admin password.');
        }

        $validated = $request->validate([
            'temporary_password' => NisValidation::passwordRules(confirmed: false),
        ], NisValidation::messages());

        $user->update([
            'password' => Hash::make($validated['temporary_password']),
            'must_change_password' => true,
            'failed_login_attempts' => 0,
            'locked_until' => null,
            'account_status' => 'active',
        ]);

        $this->audit->log(
            category: 'user',
            action: 'officer_password_reset_by_admin',
            description: "Administrator issued temporary password rotation for officer {$user->display_identity}.",
            auditable: $user,
            actor: $request->user()
        );

        return back()->with('success', "Temporary password set for {$user->display_identity}. Password change will be required on next login.");
    }
}
