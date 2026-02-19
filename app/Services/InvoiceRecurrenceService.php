<?php

namespace App\Services;

use App\Models\Invoice;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class InvoiceRecurrenceService
{
    /**
     * Generate missing recurring invoices up to today.
     * Returns number of invoices created.
     */
    public function run(): int
    {
        $created = 0;
        $today = Carbon::now('America/Sao_Paulo')->startOfDay();

        // Base: only parent invoices with recurrence configured AND type = 'subscription'
        $parents = Invoice::query()
            ->whereNull('parent_invoice_id')
            ->where('type', 'subscription') // APENAS faturas do tipo assinatura
            ->where(function ($q) {
                $q->where('infinite_recurrence', true)
                  ->orWhereNotNull('total_cycles');
            })
            ->get();

        foreach ($parents as $parent) {
            // Garante que a fatura mestre tenha cycle_number = 1
            if (($parent->total_cycles || $parent->infinite_recurrence) && empty($parent->cycle_number)) {
                $parent->update(['cycle_number' => 1, 'is_recurring' => true]);
            }

            // Must have a due date and a period
            if (empty($parent->duedate)) {
                continue;
            }
            $period = $parent->recurrence_period ?: 'mensal';

            // Determine last generated due date (parent or latest child)
            $lastChildDate = $parent->childInvoices()->max('duedate');
            $lastDate = Carbon::parse($parent->duedate);
            if ($lastChildDate) {
                $lastDate = Carbon::parse($lastChildDate);
            }

            // Compute next expected date
            $nextDate = $this->addPeriod($lastDate->copy(), $period);

            // Count children to enforce total_cycles
            $childrenCount = (int) $parent->childInvoices()->count();

            while ($nextDate->lte($today)) {
                // Stop if limited and reached max cycles
                if (!$parent->infinite_recurrence && $parent->total_cycles !== null) {
                    if ($childrenCount >= ((int) $parent->total_cycles - 1)) {
                        break;
                    }
                }

                // Skip if a child for this cycle already exists (primary protection against duplicates)
                $cycleNumber = $childrenCount + 2; // +2 porque a master é ciclo 1
                $alreadyExists = $parent->childInvoices()
                    ->where('cycle_number', $cycleNumber)
                    ->exists();
                
                if ($alreadyExists) {
                    Log::info("Invoice cycle {$cycleNumber} already exists for parent {$parent->id}, skipping");
                    $childrenCount++;
                    $nextDate = $this->addPeriod($nextDate, $period);
                    continue;
                }

                // Additional check: ensure no invoice exists for this exact due date
                $dueDateExists = $parent->childInvoices()
                    ->whereDate('duedate', $nextDate->toDateString())
                    ->exists();
                    
                if ($dueDateExists) {
                    Log::info("Invoice with due date {$nextDate->toDateString()} already exists for parent {$parent->id}, skipping");
                    $childrenCount++;
                    $nextDate = $this->addPeriod($nextDate, $period);
                    continue;
                }

                // Create next occurrence as child invoice
                $childData = [
                    'type' => $parent->type ?? 'subscription', // Garantir que type seja 'subscription'
                    'company_id' => $parent->company_id,
                    'user_company_id' => $parent->user_company_id,
                    // Remover hash - será gerado automaticamente pelo modelo
                    'date' => $nextDate->toDateString(),
                    'duedate' => $nextDate->toDateString(),
                    'coupon_id' => $parent->coupon_id,
                    'taxa_id' => $parent->taxa_id,
                    'subtotal' => $parent->subtotal,
                    'total_tax' => $parent->total_tax,
                    'coupon_discount' => $parent->coupon_discount,
                    'total' => $parent->total,
                    'value' => $parent->value,
                    'status' => 'pending', // StatusEnum::INVOICE_PENDING - Correto!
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
                    'cycle_number' => $childrenCount + 2, // +2 porque a master é ciclo 1
                ];

                DB::transaction(function () use ($childData, $parent, &$created) {
                    try {
                        $childInvoice = Invoice::create($childData);
                        
                        // Copy items from parent invoice
                        foreach ($parent->items as $item) {
                            $childInvoice->items()->create([
                                'name' => $item->name,
                                'description' => $item->description,
                                'unit' => $item->unit,
                                'value' => $item->value,
                                'tax_id' => $item->tax_id,
                            ]);
                        }
                        
                        $created++;
                        Log::info("Invoice recurrence created: parent_id={$parent->id}, cycle={$childData['cycle_number']}, hash={$childInvoice->hash}");
                    } catch (\Exception $e) {
                        Log::error("Error creating invoice recurrence for parent {$parent->id}: " . $e->getMessage());
                        throw $e;
                    }
                });

                $childrenCount++;
                $nextDate = $this->addPeriod($nextDate, $period);
            }
        }

        if ($created > 0) {
            Log::info('InvoiceRecurrenceService: created '.$created.' recurring invoices.');
        }

        return $created;
    }

    /** Add a period to a date according to business recurrence. */
    private function addPeriod(Carbon $date, string $period): Carbon
    {
        return match (strtolower($period)) {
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