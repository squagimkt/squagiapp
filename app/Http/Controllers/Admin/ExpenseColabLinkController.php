<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ColabPayment;
use App\Models\Expense;
use App\Models\ExpenseColabPayment;
use Illuminate\Http\Request;

class ExpenseColabLinkController extends Controller
{
    /**
     * Detach a collaborator payment from an expense and recalc expense value.
     */
    public function detach(Request $request, Expense $expense, ColabPayment $colabPayment)
    {
        // Ensure the colab payment is currently linked to this expense
        if ((int)$colabPayment->expense_id !== (int)$expense->id) {
            return response()->json([
                'success' => false,
                'message' => 'Pagamento não está vinculado a esta despesa.'
            ], 404);
        }

        // Remove pivot and unlink
        ExpenseColabPayment::where('expense_id', $expense->id)
            ->where('colab_payment_id', $colabPayment->id)
            ->delete();

        $colabPayment->update([
            'expense_id' => null,
            'status' => 'pending',
        ]);

        // Recalculate total value of expense based on remaining linked collaborator payments
        $newTotal = ColabPayment::where('expense_id', $expense->id)->sum('value');
        $expense->update(['value' => $newTotal]);

        return $request->wantsJson()
            ? response()->json(['success' => true, 'expense_id' => $expense->id, 'new_total' => $newTotal])
            : back();
    }
}
