<?php

namespace App\Policies;

use App\Models\CompanyKey;
use App\Models\Company;
use App\Models\User;

class CompanyKeyPolicy
{
    /**
     * Determine whether the user can view any company keys.
     */
    public function viewAny(User $user, Company $company): bool
    {
        // Allow global admins or company members
        if ($user->role === 'admin') {
            return true;
        }
        
        return $user->companies()
            ->where('company_id', $company->id)
            ->wherePivot('status', true)
            ->exists();
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, CompanyKey $companyKey): bool
    {
        // Allow global admins or company members
        if ($user->role === 'admin') {
            return true;
        }
        
        return $user->companies()
            ->where('company_id', $companyKey->company_id)
            ->wherePivot('status', true)
            ->exists();
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user, Company $company): bool
    {
        // Allow global admins or company members/owners
        if ($user->role === 'admin') {
            return true;
        }
        
        return $user->companies()
            ->where('company_id', $company->id)
            ->whereIn('role', ['owner', 'member'])
            ->wherePivot('status', true)
            ->exists();
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, CompanyKey $companyKey): bool
    {
        // Allow global admins or company members/owners
        if ($user->role === 'admin') {
            return true;
        }
        
        return $user->companies()
            ->where('company_id', $companyKey->company_id)
            ->whereIn('role', ['owner', 'member'])
            ->wherePivot('status', true)
            ->exists();
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, CompanyKey $companyKey): bool
    {
        // Allow global admins or company owners
        if ($user->role === 'admin') {
            return true;
        }
        
        return $user->companies()
            ->where('company_id', $companyKey->company_id)
            ->where('role', 'owner')
            ->wherePivot('status', true)
            ->exists();
    }

    /**
     * Determine whether the user can toggle the model's active status.
     */
    public function toggle(User $user, CompanyKey $companyKey): bool
    {
        // Allow global admins or company members/owners
        if ($user->role === 'admin') {
            return true;
        }
        
        return $user->companies()
            ->where('company_id', $companyKey->company_id)
            ->whereIn('role', ['owner', 'member'])
            ->wherePivot('status', true)
            ->exists();
    }
}
