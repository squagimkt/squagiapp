<?php

namespace App\Services;

use App\Models\Expense;
use App\Enums\StatusEnum;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ExpenseRecurrenceService
{
    /**
     * Generate missing recurring expenses up to today.
     * Returns number of expenses created.
     */
    public function run(): int
    {
        $created = 0;
        $today = Carbon::now('America/Sao_Paulo')->startOfDay();

        // Base: only parent expenses, fixed type, with recurrence configured
        $parents = Expense::query()
            ->where('type', 'fixa')
            ->whereNull('parent_expense_id')
            ->where(function ($q) {
                $q->where('infinite_recurrence', true)
                  ->orWhereNotNull('total_parcels');
            })
            ->get();

        foreach ($parents as $parent) {
            // Garante que a despesa mestre tenha parcel_number = 1
            if (($parent->total_parcels || $parent->infinite_recurrence) && empty($parent->parcel_number)) {
                $parent->update(['parcel_number' => '1', 'is_parcel' => true]);
            }

            // Must have a due date and a period
            if (empty($parent->payment_limit_date)) {
                continue;
            }
            $period = $parent->recurrence_period ?: 'mensal';

            // Determine last generated due date (parent or latest child)
            $lastChildDate = $parent->children()->max('payment_limit_date');
            $lastDate = Carbon::parse($parent->payment_limit_date);
            if ($lastChildDate) {
                $lastDate = Carbon::parse($lastChildDate);
            }

            // Compute next expected date
            $nextDate = $this->addPeriod($lastDate->copy(), $period);

            // Count children to enforce total_parcels (treat as number of repetitions beyond the parent)
            $childrenCount = (int) $parent->children()->count();

            while ($nextDate->lte($today)) {
                // Stop if limited and reached max repetitions
                // Como a master é a parcela 1, só precisamos criar (total_parcels - 1) filhos
                if (!$parent->infinite_recurrence && $parent->total_parcels !== null) {
                    if ($childrenCount >= ((int) $parent->total_parcels - 1)) {
                        break;
                    }
                }

                // Skip if a child for this due date already exists (idempotency)
                $alreadyExists = $parent->children()
                    ->whereDate('payment_limit_date', $nextDate->toDateString())
                    ->exists();
                if ($alreadyExists) {
                    $childrenCount++;
                    $nextDate = $this->addPeriod($nextDate, $period);
                    continue;
                }

                // Create next occurrence as child expense
                $childData = [
                    'name' => $parent->name,
                    'type' => 'fixa',
                    'comment' => $parent->comment,
                    'status' => StatusEnum::EXPENSE_PENDING,
                    'payment_limit_date' => $nextDate->toDateString(),
                    'category_id' => $parent->category_id,
                    'value' => $parent->value,
                    'infinite_recurrence' => $parent->infinite_recurrence,
                    'recurrence_period' => $parent->recurrence_period,
                    'billable' => $parent->billable,
                    'user_id' => $parent->user_id,
                    'company_id' => $parent->company_id,
                    'code' => null, // não reutiliza código/boleto anterior
                    'file' => null,
                    'due_date_reminder' => $parent->due_date_reminder,
                    'reminder_days' => $parent->reminder_days,
                    'parent_expense_id' => $parent->id,
                    'is_parcel' => true,
                    'parcel_number' => (string) ($childrenCount + 2), // +2 porque a master é parcela 1
                    'total_parcels' => $parent->total_parcels,
                ];

                DB::transaction(function () use ($childData, &$created) {
                    Expense::create($childData);
                    $created++;
                });

                $childrenCount++;
                $nextDate = $this->addPeriod($nextDate, $period);
            }
        }

        if ($created > 0) {
            Log::info('ExpenseRecurrenceService: created '.$created.' recurring expenses.');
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
