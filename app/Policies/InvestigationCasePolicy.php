<?php

namespace App\Policies;

use App\Models\InvestigationCase;
use App\Models\User;

class InvestigationCasePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('investigations.view');
    }

    public function view(User $user, InvestigationCase $case): bool
    {
        return $user->can('investigations.view');
    }

    public function create(User $user): bool
    {
        return $user->can('investigations.create');
    }

    public function update(User $user, InvestigationCase $case): bool
    {
        return $user->can('investigations.update');
    }

    public function manageHolds(User $user, InvestigationCase $case): bool
    {
        return $user->can('investigations.manage_holds');
    }

    public function liftHolds(User $user, InvestigationCase $case): bool
    {
        return $user->can('investigations.lift_holds');
    }
}
