<?php

namespace App\Policies;

use App\Models\IncomingGood;
use App\Models\User;

class IncomingGoodPolicy
{
    /**
     * Admins may access every record; operators only the records they received.
     */
    public function view(User $user, IncomingGood $incomingGood): bool
    {
        return $user->isAdmin() || $incomingGood->operator_id === $user->id;
    }

    /**
     * Determine whether the user can update the incoming goods.
     */
    public function update(User $user, IncomingGood $incomingGood): bool
    {
        return $this->view($user, $incomingGood);
    }

    /**
     * Determine whether the user can delete the incoming goods.
     */
    public function delete(User $user, IncomingGood $incomingGood): bool
    {
        return $this->view($user, $incomingGood);
    }

    /**
     * Only admins can change the verification status.
     */
    public function verify(User $user, IncomingGood $incomingGood): bool
    {
        return $user->isAdmin();
    }
}
