<?php

namespace App\Listeners;

use App\Events\InvoicePaid;
use App\Models\ActivityLog;
use Illuminate\Support\Facades\Auth;

class LogInvoicePaidActivity
{
    /**
     * Create the event listener.
     */
    public function __construct()
    {
        //
    }

    /**
     * Handle the event.
     */
    public function handle(InvoicePaid $event): void
    {
        try {
            $invoice = $event->invoice;
            
            // Prevent duplicate logging - check if activity already exists for this invoice in the last minute
            $recentActivity = \App\Models\ActivityLog::where('model_id', $invoice->id)
                ->where('model_type', $invoice::class)
                ->where('action', 'status_changed')
                ->where('category', 'invoice')
                ->where('created_at', '>=', now()->subMinute())
                ->exists();
            
            if ($recentActivity) {
                \Log::info('⚠️ Skipped duplicate invoice paid log', ['invoice_id' => $invoice->id]);
                return;
            }
            
            // Create activity log for invoice payment
            ActivityLog::create([
                'user_id' => Auth::id(),
                'user_type' => 'user',
                'user_name' => Auth::user() 
                    ? Auth::user()->first_name . ' ' . Auth::user()->last_name 
                    : 'Sistema',
                'company_id' => $invoice->company_id,
                'action' => 'status_changed',
                'model_type' => $invoice::class,
                'model_id' => $invoice->id,
                'category' => 'invoice',
                'description' => $this->formatDescription($invoice),
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
                'lead_id' => $invoice->lead_id,
            ]);
            
            \Log::info('✓ Logged invoice paid activity', [
                'invoice_id' => $invoice->id,
                'subtotal' => $invoice->subtotal
            ]);
            
        } catch (\Exception $e) {
            \Log::error('Failed to log invoice paid activity', [
                'invoice_id' => $event->invoice->id,
                'error' => $e->getMessage()
            ]);
        }
    }
    
    /**
     * Format invoice description for activity log when paid
     * Uses invoice.subtotal as the amount (which never changes)
     */
    private function formatDescription($invoice): string
    {
        $status = 'Pago';
        $duedate = $invoice->duedate
            ? \Carbon\Carbon::parse($invoice->duedate)->format('d/m/Y')
            : '-';
        $value = $invoice->subtotal
            ? 'R$ ' . number_format($invoice->subtotal, 2, ',', '.')
            : '-';
        
        // Get payment method from the last payment
        $lastPayment = $invoice->payments()
            ->latest('date')
            ->first();
        $paymentMethodLabel = $lastPayment 
            ? $this->getPaymentMethodLabel($lastPayment->paymentmethod)
            : 'Pago';

        return "#$invoice->id\nStatus: {$status}\nVencimento: {$duedate}\nValor: {$value}\nMétodo: {$paymentMethodLabel}";
    }
    
    /**
     * Get readable payment method label
     */
    private function getPaymentMethodLabel(?string $method): string
    {
        $methods = [
            'mercadopago_link' => 'Mercado Pago',
            'mercadopago_pix' => 'Mercado Pago PIX',
            'asaas_link' => 'Asaas',
            'asaas_pix' => 'Asaas PIX',
            'manual' => 'Baixa Manual',
            'boleto' => 'Boleto',
            'cartao' => 'Cartão',
            'pix' => 'PIX',
            'deposito' => 'Depósito',
            'transferencia' => 'Transferência',
        ];
        
        return $methods[$method] ?? ucfirst($method ?? 'Outro');
    }
}

