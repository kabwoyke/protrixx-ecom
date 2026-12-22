<?php

namespace App\Policies;

use App\Domain\Customers\Role;
use App\Models\User;

/** Categories and products: staff maintain them, only the owner deletes. */
class CatalogPolicy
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
        return $user->hasAnyRole(Role::cases());
    }

    public function update(User $user): bool
    {
        return $user->hasAnyRole(Role::cases());
    }

    public function delete(User $user): bool
    {
        return $user->hasRole(Role::Owner);
    }

    public function deleteAny(User $user): bool
    {
        return $user->hasRole(Role::Owner);
    }
}
