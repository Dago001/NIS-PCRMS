<?php

namespace App\Policies;

use App\Models\Passport;
use App\Models\User;

class PassportPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('passports.view');
    }

    public function view(User $user, Passport $passport): bool
    {
        return $user->can('passports.view');
    }

    public function viewUnmasked(User $user, Passport $passport): bool
    {
        return $user->can('passports.view_unmasked');
    }

    public function create(User $user): bool
    {
        return $user->can('passports.create');
    }

    public function updateDraft(User $user, Passport $passport): bool
    {
        return $passport->is_draft && $user->can('passports.create');
    }

    public function uploadDocument(User $user, Passport $passport): bool
    {
        return $user->can('documents.upload');
    }

    public function downloadDocument(User $user, Passport $passport): bool
    {
        return $user->can('documents.download');
    }

    public function assignStorage(User $user, Passport $passport): bool
    {
        return $user->can('storage.assign');
    }

    public function delete(User $user, Passport $passport): bool
    {
        // Historical passport records must NEVER be deleted
        return false;
    }
}
