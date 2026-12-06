<?php

namespace App\Policies;

use App\Models\Tender;
use App\Models\User;

/**
 * Ownership only: an institution acts on its own tenders. Which status allows
 * which action is checked in the controller (409), not here (403).
 */
class TenderPolicy
{
    private function owns(User $user, Tender $tender): bool
    {
        return $user->institution !== null && $user->institution->id === $tender->institution_id;
    }

    public function view(User $user, Tender $tender): bool
    {
        return $this->owns($user, $tender);
    }

    public function update(User $user, Tender $tender): bool
    {
        return $this->owns($user, $tender);
    }

    public function delete(User $user, Tender $tender): bool
    {
        return $this->owns($user, $tender);
    }

    public function publish(User $user, Tender $tender): bool
    {
        return $this->owns($user, $tender);
    }
}
