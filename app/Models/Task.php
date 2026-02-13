<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Task extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'description',
        'company_id',
        'user_id',
        'colab_id',
        'expense_id',
        'status',
    ];

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // Colaborador responsável (quando diferente de user_id ou para vínculo explícito)
    public function collaborator()
    {
        return $this->belongsTo(User::class, 'colab_id');
    }

    // Despesa vinculada à tarefa (opcional)
    public function expense()
    {
        return $this->belongsTo(Expense::class);
    }

    public function colabPayments()
    {
        return $this->hasMany(ColabPayment::class);
    }

    // Notas vinculadas à tarefa
    public function notes()
    {
        return $this->hasMany(Note::class);
    }
}