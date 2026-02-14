<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Lead;

class LeadPolicy
{
    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Lead $lead): bool
    {
        return true; // Anyone can view a lead
    }

    /**
     * Determine whether the user can update the model.
     * Blocks updates if the lead is converted
     */
    public function update(User $user, Lead $lead): bool
    {
        // Block editing of converted leads
        if ($lead->isConverted()) {
            return false;
        }

        return true;
    }

    /**
     * Determine whether the user can delete the model.
     * Blocks deletion of converted leads
     */
    public function delete(User $user, Lead $lead): bool
    {
        // Block deletion of converted leads
        if ($lead->isConverted()) {
            return false;
        }

        return true;
    }

    /**
     * Determine whether the user can move the lead to another stage.
     * Blocks moving converted leads
     */
    public function move(User $user, Lead $lead): bool
    {
        // Block moving converted leads
        if ($lead->isConverted()) {
            return false;
        }

        return true;
    }

    /**
     * Determine whether the user can create estimates for this lead.
     * Blocks creation of estimates for converted leads
     */
    public function createEstimate(User $user, Lead $lead): bool
    {
        // Block estimate creation if lead is converted
        if ($lead->isConverted()) {
            return false;
        }

        return true;
    }

    /**
     * Determine whether the user can create invoices for this lead.
     * Blocks creation of invoices for converted leads
     */
    public function createInvoice(User $user, Lead $lead): bool
    {
        // Block invoice creation if lead is converted
        if ($lead->isConverted()) {
            return false;
        }

        return true;
    }

    /**
     * Determine whether the user can create reminders for this lead.
     * Blocks creation of reminders for converted leads
     */
    public function createReminder(User $user, Lead $lead): bool
    {
        // Block reminder creation if lead is converted
        if ($lead->isConverted()) {
            return false;
        }

        return true;
    }

    /**
     * Determine whether the user can create notes for this lead.
     * Allows viewing existing notes but blocks creation of new ones for converted leads
     */
    public function createNote(User $user, Lead $lead): bool
    {
        // Block note creation if lead is converted
        if ($lead->isConverted()) {
            return false;
        }

        return true;
    }
}
