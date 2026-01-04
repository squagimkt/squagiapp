<?php

namespace App\Listeners;

use App\Events\InvoicePaid;
use App\Models\Invoice;
use App\Services\InvoiceRecurrenceService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class GenerateNextRecurringInvoice
{
    /**
     * Handle the event to generate next recurring invoice after payment.
     */
    public function handle(InvoicePaid $event): void
    {
        $invoice = $event->invoice;
        
        // Carrega relacionamentos necessários
        if (!$invoice->relationLoaded('parentInvoice')) {
            $invoice->load('parentInvoice', 'items');
        }
        
        Log::info("🎯 GenerateNextRecurringInvoice listener triggered for Invoice #{$invoice->id}");

        // Determine if this is a master or child invoice
        $isMasterInvoice = !$invoice->parent_invoice_id;
        
        if ($isMasterInvoice) {
            Log::info("👑 Invoice #{$invoice->id} is a MASTER invoice, checking if recurrent...");
            $this->handleMasterInvoicePaid($invoice);
        } else {
            Log::info("👶 Invoice #{$invoice->id} is a CHILD invoice, generating next...");
            $this->handleChildInvoicePaid($invoice);
        }
    }

    /**
     * Handle payment of a MASTER recurring invoice
     */
    private function handleMasterInvoicePaid(Invoice $invoice): void
    {
        // Only process if master is configured for recurrence
        if (!$invoice->is_recurring && !$invoice->infinite_recurrence) {
            Log::info("⚠️ Master #{$invoice->id} is not configured for recurrence, skipping");
            return;
        }

        Log::info("✅ Master is configured for recurrence", [
            'is_recurring' => $invoice->is_recurring,
            'infinite_recurrence' => $invoice->infinite_recurrence,
            'total_cycles' => $invoice->total_cycles,
        ]);

        // Check if we should generate next invoice (first child)
        if (!$invoice->infinite_recurrence && $invoice->total_cycles !== null) {
            if ($invoice->total_cycles < 2) {
                Log::info("Invoice #{$invoice->id}: Max cycles (1) reached, not generating next");
                return;
            }
        }

        try {
            $period = $invoice->recurrence_period ?: 'mensal';
            $nextCycle = 2; // First child
            $nextDueDate = $this->addPeriod(Carbon::parse($invoice->duedate), $period);

            // Validação: Não gerar fatura se estiver mais de 1 mês à frente
            $today = Carbon::now();
            $maxAllowedDate = $today->copy()->addMonth()->endOfMonth();
            
            if ($nextDueDate > $maxAllowedDate) {
                Log::info("⏸️ Skipping generation: next invoice date {$nextDueDate->format('Y-m-d')} is too far in the future (max allowed: {$maxAllowedDate->format('Y-m-d')})", [
                    'current_date' => $today->format('Y-m-d'),
                    'max_allowed' => $maxAllowedDate->format('Y-m-d'),
                ]);
                return;
            }

            // Check if next invoice already exists
            $nextExists = $invoice->childInvoices()
                ->where('cycle_number', $nextCycle)
                ->exists();

            if ($nextExists) {
                Log::info("Invoice #{$invoice->id}: Cycle {$nextCycle} already exists");
                return;
            }

            // Create first child invoice
            $childData = [
                'type' => $invoice->type,
                'company_id' => $invoice->company_id,
                'user_company_id' => $invoice->user_company_id,
                'hash' => bin2hex(random_bytes(16)),
                'date' => $nextDueDate->toDateString(),
                'duedate' => $nextDueDate->toDateString(),
                'coupon_id' => $invoice->coupon_id,
                'taxa_id' => $invoice->taxa_id,
                'subtotal' => $invoice->subtotal,
                'total_tax' => $invoice->total_tax,
                'coupon_discount' => $invoice->coupon_discount,
                'total' => $invoice->total,
                'value' => $invoice->value,
                'status' => 'pending',
                'addedfrom' => $invoice->addedfrom,
                'allowed_payment_modes' => $invoice->allowed_payment_modes,
                'clientnote' => $invoice->clientnote,
                'adminnote' => $invoice->adminnote,
                'collaborator_id' => $invoice->collaborator_id,
                'discount' => $invoice->discount,
                'discount_type' => $invoice->discount_type,
                'infinite_recurrence' => $invoice->infinite_recurrence,
                'recurrence_period' => $invoice->recurrence_period,
                'total_cycles' => $invoice->total_cycles,
                'parent_invoice_id' => $invoice->id,
                'is_recurring' => true,
                'cycle_number' => $nextCycle,
            ];

            $nextInvoice = Invoice::create($childData);

            // Copy items from master
            foreach ($invoice->items as $item) {
                $nextInvoice->items()->create([
                    'name' => $item->name,
                    'description' => $item->description,
                    'unit' => $item->unit,
                    'value' => $item->value,
                    'tax_id' => $item->tax_id,
                ]);
            }

            Log::info("✨ Successfully generated next invoice #{$nextInvoice->id} (cycle {$nextCycle}) from master #{$invoice->id}");
        } catch (\Exception $e) {
            Log::error("❌ Error generating next recurring invoice from master #{$invoice->id}: " . $e->getMessage());
        }
    }

    /**
     * Handle payment of a CHILD recurring invoice
     */
    private function handleChildInvoicePaid(Invoice $invoice): void
    {
        $parent = $invoice->parentInvoice;
        
        Log::info("👶 Processing child invoice #{$invoice->id} payment", [
            'child_cycle' => $invoice->cycle_number,
            'child_duedate' => $invoice->duedate,
            'parent_id' => $parent->id,
            'parent_recurrence' => $parent->recurrence_period,
        ]);

        // Only process if parent is configured for recurrence
        if (!$parent->is_recurring && !$parent->infinite_recurrence) {
            Log::info("⚠️ Parent #{$parent->id} is not configured for recurrence, skipping");
            return;
        }

        Log::info("✅ Parent is configured for recurrence", [
            'is_recurring' => $parent->is_recurring,
            'infinite_recurrence' => $parent->infinite_recurrence,
            'total_cycles' => $parent->total_cycles,
        ]);

        // Check if we should generate next invoice
        if (!$parent->infinite_recurrence && $parent->total_cycles !== null) {
            $childrenCount = $parent->childInvoices()->count();
            if ($childrenCount >= $parent->total_cycles) {
                Log::info("Invoice #{$invoice->id}: Max cycles reached for parent #{$parent->id}, not generating next");
                return;
            }
        }

        // Generate next invoice in the series
        try {
            $period = $parent->recurrence_period ?: 'mensal';
            $nextCycle = ($invoice->cycle_number) + 1;
            $nextDueDate = $this->addPeriod(Carbon::parse($invoice->duedate), $period);

            // Validação: Não gerar fatura se estiver mais de 1 mês à frente
            $today = Carbon::now();
            $maxAllowedDate = $today->copy()->addMonth()->endOfMonth();
            
            if ($nextDueDate > $maxAllowedDate) {
                Log::info("⏸️ Skipping generation: next invoice date {$nextDueDate->format('Y-m-d')} is too far in the future (max allowed: {$maxAllowedDate->format('Y-m-d')})", [
                    'current_date' => $today->format('Y-m-d'),
                    'max_allowed' => $maxAllowedDate->format('Y-m-d'),
                ]);
                return;
            }

            Log::info("📅 Next invoice calculation", [
                'current_cycle' => $invoice->cycle_number,
                'next_cycle' => $nextCycle,
                'current_duedate' => $invoice->duedate->format('Y-m-d'),
                'next_duedate' => $nextDueDate->format('Y-m-d'),
                'period' => $period,
            ]);

            // Check if next invoice already exists
            $nextExists = $parent->childInvoices()
                ->where('cycle_number', $nextCycle)
                ->exists();

            if ($nextExists) {
                Log::info("Invoice #{$invoice->id}: Next cycle {$nextCycle} already exists for parent #{$parent->id}");
                return;
            }

            // Create next invoice
            $childData = [
                'type' => $parent->type,
                'company_id' => $parent->company_id,
                'user_company_id' => $parent->user_company_id,
                'hash' => bin2hex(random_bytes(16)),
                'date' => $nextDueDate->toDateString(),
                'duedate' => $nextDueDate->toDateString(),
                'coupon_id' => $parent->coupon_id,
                'taxa_id' => $parent->taxa_id,
                'subtotal' => $parent->subtotal,
                'total_tax' => $parent->total_tax,
                'coupon_discount' => $parent->coupon_discount,
                'total' => $parent->total,
                'value' => $parent->value,
                'status' => 'pending',
                'addedfrom' => $parent->addedfrom,
                'allowed_payment_modes' => $parent->allowed_payment_modes,
                'clientnote' => $parent->clientnote,
                'adminnote' => $parent->adminnote,
                'collaborator_id' => $parent->collaborator_id,
                'discount' => $parent->discount,
                'discount_type' => $parent->discount_type,
                'infinite_recurrence' => $parent->infinite_recurrence,
                'recurrence_period' => $parent->recurrence_period,
                'total_cycles' => $parent->total_cycles,
                'parent_invoice_id' => $parent->id,
                'is_recurring' => true,
                'cycle_number' => $nextCycle,
            ];

            $nextInvoice = Invoice::create($childData);

            // Copy items from parent
            foreach ($parent->items as $item) {
                $nextInvoice->items()->create([
                    'name' => $item->name,
                    'description' => $item->description,
                    'unit' => $item->unit,
                    'value' => $item->value,
                    'tax_id' => $item->tax_id,
                ]);
            }

            Log::info("✨ Successfully generated next invoice #{$nextInvoice->id} (cycle {$nextCycle}) from child #{$invoice->id}");
        } catch (\Exception $e) {
            Log::error("❌ Error generating next recurring invoice from child #{$invoice->id}: " . $e->getMessage());
        }
    }

    /**
     * Add a period to a date according to business recurrence.
     */
    private function addPeriod(Carbon $date, string $period): Carbon
    {
        return match ($period) {
            'semanal' => $date->addWeek(),
            'quinzenal' => $date->addWeeks(2),
            'mensal' => $date->addMonth(),
            'bimestral' => $date->addMonths(2),
            'trimestral' => $date->addMonths(3),
            'semestral' => $date->addMonths(6),
            'anual' => $date->addYear(),
            default => $date->addMonth(),
        };
    }
}
