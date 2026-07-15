<?php

namespace App\Policies;

use App\Models\GmailAccount;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class GmailAccountPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, GmailAccount $gmailAccount): bool
    {
        return $user->id === $gmailAccount->user_id;
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return true;
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, GmailAccount $gmailAccount): bool
    {
        return $user->id === $gmailAccount->user_id;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, GmailAccount $gmailAccount): bool
    {
        return $user->id === $gmailAccount->user_id;
    }

    /**
     * Determine whether the user can sync the model.
     */
    public function sync(User $user, GmailAccount $gmailAccount): bool
    {
        return $user->id === $gmailAccount->user_id;
    }
}
