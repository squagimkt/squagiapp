<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\InvoicePayment;
use App\Models\Taxa;
use App\Enums\StatusEnum;
use App\Events\InvoicePaid;
use Illuminate\Support\Facades\DB;

class InvoiceService
{
    /**
     * Calculate totals for an invoice given an items array.
     * Items: [ ['name'=>..., 'unit'=>float, 'value'=>float, 'tax_id'=>array], ... ]
     * Returns array with subtotal, total_tax, total, coupon_discount
     */
    public function calculateTotals(array $items): array
    {
        $subtotal = 0.0;
        $totalTax = 0.0;

        foreach ($items as $it) {
            $unit = isset($it['unit']) ? (float)$it['unit'] : (isset($it['qty']) ? (float)$it['qty'] : 1.0);
            $unitValue = isset($it['value']) ? (float)$it['value'] : 0.0;
            $line = $unit * $unitValue;
            $subtotal += $line;

            // Process tax_id as array of tax IDs
            $taxIds = $this->processTaxIds($it);
            $totalTax += $this->calculateItemTaxAmount($line, $taxIds);
        }

        $total = $subtotal + $totalTax;

        return [
            'subtotal' => round($subtotal, 2),
            'total_tax' => round($totalTax, 2),
            'coupon_discount' => 0.0,
            'total' => round($total, 2),
        ];
    }

    /**
     * Persist items and update invoice totals inside a transaction.
     */
    public function persistItemsAndTotals(Invoice $invoice, array $items)
    {
        return DB::transaction(function () use ($invoice, $items) {
            // Lock invoice for update
            $invoice = Invoice::where('id', $invoice->id)->lockForUpdate()->first();

            // Delete existing items and recreate (simple approach)
            $invoice->items()->delete();

            $subtotal = 0;
            $totalTax = 0;

            foreach ($items as $index => $itemData) {
                // Normaliza os dados do item
                $unit = $this->normalizeDecimal($itemData['unit'] ?? $itemData['qty'] ?? 1);
                $unitValue = $this->normalizeDecimal($itemData['value'] ?? 0);
                
                // Processa as taxas - converte para array de IDs
                $taxIds = $this->processTaxIds($itemData);

                // Cria o item
                $invoiceItem = InvoiceItem::create([
                    'invoice_id' => $invoice->id,
                    'name' => $itemData['name'] ?: ($itemData['description'] ?: 'Item'),
                    'description' => $itemData['description'] ?? '',
                    'unit' => $unit,
                    'value' => $unitValue,
                    'tax_id' => $taxIds, // Array de IDs das taxas
                    'item_order' => $index + 1,
                ]);

                // Calcula subtotal
                $itemSubtotal = $unit * $unitValue;
                $subtotal += $itemSubtotal;

                // Calcula impostos deste item
                $itemTaxAmount = $this->calculateItemTaxAmount($itemSubtotal, $taxIds);
                $totalTax += $itemTaxAmount;
            }

            // Atualiza totais da fatura
            $invoice->update([
                'subtotal' => $subtotal,
                'total_tax' => $totalTax,
                'total' => $subtotal + $totalTax,
                'value' => $subtotal + $totalTax, // Alias para total
            ]);

            return $invoice;
        });
    }

    /**
     * Record a payment safely with idempotency check on transactionid
     */
    public function recordPayment(Invoice $invoice, array $data): InvoicePayment
    {
        return DB::transaction(function () use ($invoice, $data) {
            $invoice = Invoice::where('id', $invoice->id)->lockForUpdate()->first();

            if (!empty($data['transactionid'])) {
                $exists = InvoicePayment::where('transactionid', $data['transactionid'])->exists();
                if ($exists) {
                    // return existing payment
                    return InvoicePayment::where('transactionid', $data['transactionid'])->first();
                }
            }

            $payment = new InvoicePayment([
                'invoice_id' => $invoice->id,
                'payer_company_id' => $data['payer_company_id'] ?? null,
                'payer_user_id' => $data['payer_user_id'] ?? null,
                'value' => $data['value'],
                'paymentmode' => $data['paymentmode'] ?? null,
                'paymentmethod' => $data['paymentmethod'] ?? null,
                'date' => $data['date'] ?? now(),
                'daterecorded' => now(),
                'transactionid' => $data['transactionid'] ?? null,
                'note' => $data['note'] ?? null,
            ]);

            $payment->save();

            // Update invoice status after payment
            $this->updateInvoiceStatus($invoice);

            return $payment;
        });
    }

    /**
     * Update invoice status based on payments
     */
    public function updateInvoiceStatus(Invoice $invoice, bool $dispatchEvent = true): void
    {
        $eventToDispatch = null;

        DB::transaction(function () use ($invoice, &$eventToDispatch) {
            $invoice = Invoice::where('id', $invoice->id)->lockForUpdate()->first();

            $totalPaid = $invoice->payments()->sum('value');
            $remaining = $invoice->total - $totalPaid;

            $wasPaid = $invoice->status === StatusEnum::INVOICE_PAID;

            if ($totalPaid <= 0) {
                // No payments, set to pending
                $invoice->status = StatusEnum::INVOICE_PENDING;
                $invoice->date_payment = null;
            } elseif ($remaining <= 0) {
                // Fully paid
                $invoice->status = StatusEnum::INVOICE_PAID;
                if (!$invoice->date_payment) {
                    $invoice->date_payment = $invoice->payments()->latest('date')->first()?->date ?? now();
                }
            } else {
                // Partially paid - set to pending
                $invoice->status = StatusEnum::INVOICE_PENDING;
                $invoice->date_payment = null;
            }

            $invoice->save();

            // 🎯 Marcar para disparar evento se invoice acabou de ser paga
            if (!$wasPaid && $invoice->status === StatusEnum::INVOICE_PAID) {
                $eventToDispatch = $invoice;
            }
        });

        // Disparar evento fora da transaction para garantir que o listener vê dados atualizados
        // Mas apenas se solicitado (dispatchEvent = false when called from webhook)
        if ($dispatchEvent && $eventToDispatch) {
            \Log::info("📤 Disparando InvoicePaid para Invoice #{$eventToDispatch->id}");
            InvoicePaid::dispatch($eventToDispatch);
        }
    }

    private function processTaxIds(array $itemData): ?array
    {
        $taxIds = [];

        // Coleta IDs das taxas de diferentes fontes
        if (!empty($itemData['tax_id'])) {
            if (is_array($itemData['tax_id'])) {
                $taxIds = array_merge($taxIds, $itemData['tax_id']);
            } else {
                $taxIds[] = $itemData['tax_id'];
            }
        }

        // Suporte a tax2_id legacy (se ainda vier do frontend)
        if (!empty($itemData['tax2_id'])) {
            $taxIds[] = $itemData['tax2_id'];
        }

        // Suporte a tax/tax2 legacy
        if (!empty($itemData['tax'])) {
            $taxIds[] = $itemData['tax'];
        }
        if (!empty($itemData['tax2'])) {
            $taxIds[] = $itemData['tax2'];
        }

        // Suporte ao campo taxes array (do MultiTaxSelect)
        if (!empty($itemData['taxes']) && is_array($itemData['taxes'])) {
            $taxIds = array_merge($taxIds, $itemData['taxes']);
        }

        // Remove duplicatas e valores nulos
        $taxIds = array_filter(array_unique($taxIds));

        return empty($taxIds) ? null : array_values($taxIds);
    }

    private function calculateItemTaxAmount(float $itemSubtotal, ?array $taxIds): float
    {
        if (!$taxIds) {
            return 0;
        }

        $taxes = Taxa::whereIn('id', $taxIds)->get();
        $taxAmount = 0;

        foreach ($taxes as $tax) {
            if ($tax->type === 'percent') {
                $taxAmount += $itemSubtotal * ($tax->value / 100);
            } elseif ($tax->type === 'fixed') {
                $taxAmount += $tax->value;
            }
        }

        return $taxAmount;
    }

    private function normalizeDecimal($value): float
    {
        if (is_string($value)) {
            // Convert Brazilian format to float correctly
            // "45,00" -> 45.00
            // "1.234,56" -> 1234.56
            
            // Check if it has thousand separators (dots) and decimal separator (comma)
            if (strpos($value, '.') !== false && strpos($value, ',') !== false) {
                // Format like "1.234,56" - remove dots, replace comma with dot
                $value = str_replace('.', '', $value);
                $value = str_replace(',', '.', $value);
            } else if (strpos($value, ',') !== false) {
                // Format like "45,00" - just replace comma with dot
                $value = str_replace(',', '.', $value);
            }
            // If only dots, assume it's already in English format
        }
        return (float) $value;
    }

    /**
     * Generate recurring invoices for Parcelamento/Assinatura types.
     * Creates child invoices for each cycle after the first one.
     */
    public function generateRecurringInvoices(Invoice $invoice): void
    {
        // Only generate if is_recurring and has total_cycles or infinite_recurrence
        if (!$invoice->is_recurring || !$invoice->recurrence_period || $invoice->recurrence_period === 'none') {
            return;
        }

        // For Parcelamento or manual recurrence with total_cycles > 1
        if ($invoice->infinite_recurrence) {
            // Infinite recurrence - for now, only generate the first invoice
            // This can be handled by scheduled tasks later
            return;
        }

        // Only generate cycles for non-infinite recurrence with total_cycles > 1
        if (!$invoice->total_cycles || $invoice->total_cycles <= 1) {
            return;
        }

        $totalCycles = (int)$invoice->total_cycles;
        
        // Generate child invoices for cycles 2, 3, ... N
        for ($cycleNum = 2; $cycleNum <= $totalCycles; $cycleNum++) {
            $this->createChildInvoice($invoice, $cycleNum);
        }
    }

    /**
     * Create a child invoice for a specific cycle.
     */
    private function createChildInvoice(Invoice $parent, int $cycleNumber): Invoice
    {
        return DB::transaction(function () use ($parent, $cycleNumber) {
            // Calculate the due date for this cycle based on recurrence_period
            $childDueDate = $this->calculateCycleDueDate($parent->duedate, $parent->recurrence_period, $cycleNumber - 1);

            // Create the child invoice with same data as parent
            $child = Invoice::create([
                'company_id' => $parent->company_id,
                'lead_id' => $parent->lead_id,
                'user_company_id' => $parent->user_company_id,
                'type' => $parent->type,
                'date' => $childDueDate, // Set invoice date to the same as due date for clarity
                'duedate' => $childDueDate,
                'parent_invoice_id' => $parent->id,
                'cycle_number' => $cycleNumber,
                'is_recurring' => false, // Child is not recurring itself
                'recurrence_period' => null,
                'infinite_recurrence' => false,
                'total_cycles' => null,
                'coupon_id' => $parent->coupon_id,
                'discount_type' => $parent->discount_type,
                'discount' => $parent->discount,
                'coupon_discount' => $parent->coupon_discount ?? 0,
                'clientnote' => $parent->clientnote,
                'adminnote' => $parent->adminnote,
                'subtotal' => $parent->subtotal,
                'total_tax' => $parent->total_tax,
                'total' => $parent->total,
                'value' => $parent->value,
                'hash' => bin2hex(random_bytes(16)), // Generate unique hash
                'status' => StatusEnum::INVOICE_PENDING,
                'addedfrom' => $parent->addedfrom,
                'collaborator_id' => $parent->collaborator_id,
            ]);

            // Copy items from parent to child
            foreach ($parent->items as $parentItem) {
                InvoiceItem::create([
                    'invoice_id' => $child->id,
                    'name' => $parentItem->name,
                    'description' => $parentItem->description,
                    'unit' => $parentItem->unit,
                    'value' => $parentItem->value,
                    'tax_id' => $parentItem->tax_id,
                    'item_order' => $parentItem->item_order,
                ]);
            }

            return $child;
        });
    }

    /**
     * Calculate the due date for a specific cycle based on recurrence_period.
     */
    private function calculateCycleDueDate(string $startDate, string $recurrencePeriod, int $cyclesOffset): string
    {
        $date = new \DateTime($startDate);

        $interval = match ($recurrencePeriod) {
            'semanal' => new \DateInterval('P7D'),
            'quinzenal' => new \DateInterval('P14D'),
            'mensal' => new \DateInterval('P1M'),
            'bimestral' => new \DateInterval('P2M'),
            'trimestral' => new \DateInterval('P3M'),
            'semestral' => new \DateInterval('P6M'),
            'anual' => new \DateInterval('P1Y'),
            default => new \DateInterval('P1M'),
        };

        for ($i = 0; $i < $cyclesOffset; $i++) {
            $date->add($interval);
        }

        return $date->format('Y-m-d');
    }
}
