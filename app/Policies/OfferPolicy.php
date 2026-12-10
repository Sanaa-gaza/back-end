<?php

namespace App\Policies;

use App\Models\Offer;
use App\Models\User;

/**
 * An institution acts only on offers made to its own tenders. Which status
 * allows which action is checked in OfferDecisions (409), not here (403).
 */
class OfferPolicy
{
    private function ownsTender(User $user, Offer $offer): bool
    {
        return $user->institution !== null
            && $user->institution->id === $offer->tender->institution_id;
    }

    public function view(User $user, Offer $offer): bool
    {
        return $this->ownsTender($user, $offer);
    }

    public function update(User $user, Offer $offer): bool
    {
        return $this->ownsTender($user, $offer);
    }
}
