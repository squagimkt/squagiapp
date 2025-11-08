<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Company extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'document',
        'email',
        'phone',
        'website',
        'niche',
        'country',
        'state',
        'city',
        'status',
    ];

    protected $casts = [
        'status' => 'integer',
    ];

    /**
     * Get all expenses for this company
     */
    public function expenses()
    {
        return $this->hasMany(Expense::class);
    }

    /**
     * Get all users associated with this company
     */
    public function users()
    {
        return $this->hasMany(CompanyUser::class)->with('user');
    }

    /**
     * Get users through CompanyUser relationship
     */
    public function getUsersAttribute()
    {
        return $this->users()->get()->pluck('user');
    }
}
