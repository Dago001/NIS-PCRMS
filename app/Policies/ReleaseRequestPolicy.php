<?php

namespace App\Policies;

use App\Models\ReleaseRequest;
use App\Models\User;

class ReleaseRequestPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('releases.view');
    }

    public function view(User $user, ReleaseRequest $releaseRequest): bool
    {
        return $user->can('releases.view');
    }

    public function create(User $user): bool
    {
        return $user->can('releases.create');
    }

    public function verify(User $user, ReleaseRequest $releaseRequest): bool
    {
        return $user->can('releases.verify');
    }

    public function approve(User $user, ReleaseRequest $releaseRequest): bool
    {
        if (! $user->can('releases.approve')) {
            return false;
        }

        if (config('nis.security.enforce_separation_of_duties', true) && $releaseRequest->requested_by === $user->id) {
            return false;
        }

        return true;
    }

    public function execute(User $user, ReleaseRequest $releaseRequest): bool
    {
        return $user->can('releases.execute');
    }
}
