<?php

namespace App\Policies;

use App\Domain\Customers\Role;
use App\Models\User;

/** Orders are never edited by hand: only moved on through allowed status changes. */
class OrderPolicy extends ReadOnlyPolicy
{
    /** Packing and delivery. */
    public function advance(User $user): bool
    {
        return $user->hasAnyRole(Role::cases());
    }

    /** Cancelling and refunding involve money. */
    public function close(User $user): bool
    {
        return $user->hasRole(Role::Owner);
    }
}
