<?php

namespace App\Observers;

use App\Models\Expense;
use Illuminate\Support\Facades\Storage;

class ExpenseObserver
{
    /**
     * Handle the Expense "deleting" event.
     * Clean up storage files before deletion
     */
    public function deleting(Expense $expense): void
    {
        if (empty($expense->file)) {
            return;
        }

        $path = $expense->file;

        if (Storage::disk('public')->exists($path)) {
            try {
                Storage::disk('public')->delete($path);
                \Log::info('Expense file deleted from storage', [
                    'expense_id' => $expense->id,
                    'company_id' => $expense->company_id,
                    'path' => $path,
                ]);
            } catch (\Exception $e) {
                \Log::warning('Failed to delete Expense file from storage', [
                    'expense_id' => $expense->id,
                    'company_id' => $expense->company_id,
                    'path' => $path,
                    'error' => $e->getMessage(),
                ]);
            }
        }
    }

    /**
     * Handle the Expense "deleted" event.
     */
    public function deleted(Expense $expense): void
    {
        //
    }
}
