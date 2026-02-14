<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Reminder;

class ReminderPolicy
{
    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Reminder $reminder): bool
    {
        // Can view reminders for converted leads (to show history)
        return true;
    }

    /**
     * Determine whether the user can create reminders for a lead.
     * Blocks creation if the lead is converted
     */
    public function create(User $user, Reminder $reminder = null): bool
    {
        // This is checked in LeadPolicy::createReminder
        return true;
    }

    /**
     * Determine whether the user can update the model.
     * Blocks updates for converted leads
     */
    public function update(User $user, Reminder $reminder): bool
    {
        // Check if the associated lead is converted
        if ($reminder->lead && $reminder->lead->isConverted()) {
            return false;
        }

        return $user->id === $reminder->user_id;
    }

    /**
     * Determine whether the user can delete the model.
     * Blocks deletion for converted leads (except automatic deletion during conversion)
     */
    public function delete(User $user, Reminder $reminder): bool
    {
        // Check if the associated lead is converted
        if ($reminder->lead && $reminder->lead->isConverted()) {
            return false;
        }

        return $user->id === $reminder->user_id;
    }
}
