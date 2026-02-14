<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Company;

class CompanyPolicy
{
    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Company $company): bool
    {
        return true; // Anyone can view a company
    }

    /**
     * Determine whether the user can update the model.
     * Blocks updates if the company is linked to a converted lead
     */
    public function update(User $user, Company $company): bool
    {
        // Check if this company is linked to a converted lead
        // A company is locked if it's linked to a lead that is converted
        if ($company->lead_id) {
            $lead = $company->lead;
            if ($lead && $lead->isConverted()) {
                return false;
            }
        }

        return true;
    }

    /**
     * Determine whether the user can delete the model.
     * Blocks deletion if the company is linked to a converted lead
     */
    public function delete(User $user, Company $company): bool
    {
        // Check if this company is linked to a converted lead
        if ($company->lead_id) {
            $lead = $company->lead;
            if ($lead && $lead->isConverted()) {
                return false;
            }
        }

        return true;
    }
}
