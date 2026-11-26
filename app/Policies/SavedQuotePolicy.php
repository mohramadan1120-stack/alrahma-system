<?php

namespace App\Policies;

use App\Models\SavedQuote;
use App\Models\User;

/**
 * Authorization rules for saved quotes.
 * Quotes are managed by staff holding "manage quotes"; customers never see them.
 */
class SavedQuotePolicy
{
    /** Name of the Spatie permission that unlocks quote management. */
    private const PERMISSION = 'manage quotes';

    /** May the user see the list of quotes? */
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo(self::PERMISSION);
    }

    /** May the user make a new quote? */
    public function create(User $user): bool
    {
        return $user->hasPermissionTo(self::PERMISSION);
    }

    /** May the user convert this quote? Only active, not yet converted quotes. */
    public function convert(User $user, SavedQuote $quote): bool
    {
        return $user->hasPermissionTo(self::PERMISSION)
            && ! $quote->isConverted()
            && ! $quote->isExpired();
    }
}
