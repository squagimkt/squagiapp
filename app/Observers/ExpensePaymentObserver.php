<?php

namespace App\Observers;

use App\Models\ExpensePayment;
use Illuminate\Support\Facades\Storage;

class ExpensePaymentObserver
{
    /**
     * Handle the ExpensePayment "deleting" event.
     * Clean up storage files before deletion
     */
    public function deleting(ExpensePayment $expensePayment): void
    {
        if (empty($expensePayment->file)) {
            return;
        }

        $path = $expensePayment->file;

        if (Storage::disk('public')->exists($path)) {
            try {
                Storage::disk('public')->delete($path);
                \Log::info('ExpensePayment file deleted from storage', [
                    'expense_payment_id' => $expensePayment->id,
                    'expense_id' => $expensePayment->expense_id,
                    'path' => $path,
                ]);
            } catch (\Exception $e) {
                \Log::warning('Failed to delete ExpensePayment file from storage', [
                    'expense_payment_id' => $expensePayment->id,
                    'expense_id' => $expensePayment->expense_id,
                    'path' => $path,
                    'error' => $e->getMessage(),
                ]);
            }
        }
    }

    /**
     * Handle the ExpensePayment "deleted" event.
     */
    public function deleted(ExpensePayment $expensePayment): void
    {
        //
    }
}
