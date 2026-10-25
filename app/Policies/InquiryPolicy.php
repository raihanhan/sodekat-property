<?php

namespace App\Policies;

use App\Models\User;

/**
 * Administrators read, triage, and delete inquiries; they never create them.
 */
class InquiryPolicy extends AdminResourcePolicy
{
    public function create(User $user): bool
    {
        return false;
    }

    public function reorder(User $user): bool
    {
        return false;
    }
}
