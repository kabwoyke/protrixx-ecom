<?php

namespace App\Policies;

use App\Domain\Customers\Role;
use App\Models\User;

/** Payment records are evidence: anyone on the team may read them and nobody may change them. */
class ReadOnlyPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(Role::cases());
    }

    public function view(User $user): bool
    {
        return $user->hasAnyRole(Role::cases());
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user): bool
    {
        return false;
    }

    public function delete(User $user): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
