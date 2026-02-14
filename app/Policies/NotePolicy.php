<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Note;

class NotePolicy
{
    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Note $note): bool
    {
        // Can view notes even for converted leads
        return true;
    }

    /**
     * Determine whether the user can create notes for a lead.
     * Blocks creation if the lead is converted
     */
    public function create(User $user, Note $note = null): bool
    {
        // This is checked in LeadPolicy::createNote
        return true;
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Note $note): bool
    {
        // Check if the associated lead is converted
        if ($note->lead && $note->lead->isConverted()) {
            return false;
        }

        return $user->id === $note->user_id;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Note $note): bool
    {
        // Check if the associated lead is converted
        if ($note->lead && $note->lead->isConverted()) {
            return false;
        }

        return $user->id === $note->user_id;
    }
}
