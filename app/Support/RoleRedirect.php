<?php

namespace App\Support;

use App\Models\User;

class RoleRedirect
{
    /**
     * The correct dashboard URL for a given user's role, centralized so
     * login, the root route, and the guest-middleware redirect all agree.
     */
    public static function dashboardUrl(?User $user): string
    {
        if (! $user) {
            return route('login');
        }

        return match ($user->type) {
            'gc' => route('gc.dashboard'),
            'sub-contractor' => route('sub-contractor.dashboard'),
            'staff' => route('staff.dashboard'),
            'architect' => route('architect.home'),
            'owner' => route('owner.dashboard'),
            default => route('login'),
        };
    }
}
