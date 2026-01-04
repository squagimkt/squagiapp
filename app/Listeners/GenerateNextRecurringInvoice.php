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

        // Only process child invoices of recurring series
        if (!$invoice->parent_invoice_id) {
            return;
        }

        $parent = $invoice->parent_invoice;

        // Only process if parent is configured for recurrence
        if (!$parent->is_recurring && !$parent->infinite_recurrence) {
            return;
        }

        // Check if we should generate next invoice
        if (!$parent->infinite_recurrence && $parent->total_cycles !== null) {
            $childrenCount = $parent->childInvoices()->count();
            if ($childrenCount >= $parent->total_cycles) {
                Log::info("Invoice {$invoice->id}: Max cycles reached for parent {$parent->id}, not generating next");
                return;
            }
        }

        // Generate next invoice in the series
        try {
            $period = $parent->recurrence_period ?: 'mensal';
            $nextCycle = ($invoice->cycle_number ?? 1) + 1;
            $nextDueDate = $this->addPeriod(Carbon::parse($invoice->duedate), $period);

            // Check if next invoice already exists
            $nextExists = $parent->childInvoices()
                ->where('cycle_number', $nextCycle)
                ->exists();

            if ($nextExists) {
                Log::info("Invoice {$invoice->id}: Next cycle {$nextCycle} already exists for parent {$parent->id}");
                return;
            }

            // Create next invoice
            $childData = [
                'type' => $parent->type,
                'company_id' => $parent->company_id,
                'user_company_id' => $parent->user_company_id,
                'hash' => null,
                'date' => $nextDueDate->toDateString(),
                'duedate' => $nextDueDate->toDateString(),
                'coupon_id' => $parent->coupon_id,
                'taxa_id' => $parent->taxa_id,
                'subtotal' => $parent->subtotal,
                'total_tax' => $parent->total_tax,
                'coupon_discount' => $parent->coupon_discount,
                'total' => $parent->total,
                'value' => $parent->value,
                'status' => 'unpaid',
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

            Log::info("Invoice {$invoice->id}: Successfully generated next invoice {$nextInvoice->id} (cycle {$nextCycle})");
        } catch (\Exception $e) {
            Log::error("Invoice {$invoice->id}: Error generating next recurring invoice - " . $e->getMessage());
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
