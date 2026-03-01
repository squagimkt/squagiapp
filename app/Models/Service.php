<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Traits\HasActivityLogging;

class Service extends Model
{
    use HasFactory, HasActivityLogging;

    protected $fillable = [
        'company_id',
        'collaborator_id',
        'user_id',
        'type',
        'status',
        'credits_spent',
        'completed_at',
        'term',
        'invoice_id',
    ];

    protected $casts = [
        'completed_at' => 'datetime',
        'term' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Boot method para validações
     */
    protected static function boot()
    {
        parent::boot();

        // Validação ao tentar alterar status de serviço finalizado
        static::updating(function ($service) {
            $oldStatus = $service->getOriginal('status');
            $newStatus = $service->status;

            // Não permite voltar de 'completed' para outro status
            if ($oldStatus === 'completed' && $oldStatus !== $newStatus) {
                throw new \Exception('Serviço finalizado não pode ter status alterado');
            }

            return true;
        });

        // Ao deletar
        static::deleting(function ($service) {
            if ($service->invoice_id) {
                throw new \Exception('Serviço vinculado à fatura não pode ser deletado diretamente');
            }
        });
    }

    /**
     * Get the company that requested the service
     */
    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    /**
     * Get the collaborator assigned to the service
     */
    public function collaborator()
    {
        return $this->belongsTo(User::class, 'collaborator_id');
    }

    /**
     * Get the user who created the service
     */
    public function creator()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**     * Get the invoice that this service is linked to (50/50)
     */
    public function invoice()
    {
        return $this->belongsTo(Invoice::class, 'invoice_id');
    }

    /**     * Get the logo details if type is 'logo'
     */
    public function logoDetails()
    {
        return $this->hasOne(ServiceLogo::class, 'service_id');
    }

    /**
     * Get the art details if type is 'art'
     */
    public function artDetails()
    {
        return $this->hasOne(ServiceArt::class, 'service_id');
    }

    /**
     * Alias for artDetails - used in seeder
     */
    public function arts()
    {
        return $this->artDetails();
    }

    /**
     * Get all work sessions for this service
     */
    public function workSessions()
    {
        return $this->hasMany(ServiceWorkSession::class, 'service_id');
    }

    /**
     * Get all comments for this service (ordered by oldest first)
     */
    public function comments()
    {
        return $this->hasMany(ServiceComment::class, 'service_id')->orderBy('created_at', 'asc');
    }

    /**
     * Scope to filter by status
     */
    public function scopeByStatus($query, $status)
    {
        return $query->where('status', $status);
    }

    /**
     * Scope to filter by type
     */
    public function scopeByType($query, $type)
    {
        return $query->where('type', $type);
    }

    /**
     * Scope to filter by company
     */
    public function scopeByCompany($query, $companyId)
    {
        return $query->where('company_id', $companyId);
    }

    /**
     * Scope to filter by waiting_payment status
     */
    public function scopeWaitingPayment($query)
    {
        return $query->where('status', 'waiting_payment');
    }

    /**
     * Scope to filter by canceled status
     */
    public function scopeCanceled($query)
    {
        return $query->where('status', 'canceled');
    }

    /**
     * Calculate the deadline term based on service type
     * For art services: D+2 days
     * For logo development: D+7 days
     * For logo vectorization: D+2 days
     */
    public function calculateTerm()
    {
        // For art services, always D+2
        if ($this->type === 'art') {
            return now()->addDays(2);
        }

        // For logo services, check the logo type
        $logoType = strtolower($this->logoDetails?->type);
        
        $days = match($logoType) {
            'development' => 7,      // D+7 para Desenvolvimento de logo
            'vectorization' => 2,    // D+2 para Vetorização
            default => 0,
        };

        return now()->addDays($days);
    }

    /**
     * Get the term formatted as "D+X" pattern
     */
    public function getTermDaysAttribute()
    {
        if (!$this->term) {
            return null;
        }

        $days = now()->diffInDays($this->term, absolute: true);
        return 'D+' . $days;
    }
}
