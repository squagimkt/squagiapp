<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\ExpensePaymentResource;
use App\Models\Expense;
use App\Models\ExpensePayment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ExpensePaymentController extends Controller
{
    /**
     * Armazena um novo pagamento
     */
    public function store(Request $request, Expense $expense)
    {
        $validated = $request->validate([
            'transaction_id' => 'nullable|string|max:100',
            'date' => 'required|date',
            'value' => 'required|numeric|min:0.01',
            'comment' => 'nullable|string',
            'file' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
        ]);

        $validated['expense_id'] = $expense->id;

        // Upload de comprovante
        if ($request->hasFile('file')) {
            $validated['file'] = $request->file('file')->store('expense-payments', 'public');
        }

        $payment = ExpensePayment::create($validated);

        return back()->with('success', 'Pagamento registrado com sucesso!');
    }

    /**
     * Atualiza um pagamento
     */
    public function update(Request $request, Expense $expense, ExpensePayment $payment)
    {
        $validated = $request->validate([
            'transaction_id' => 'nullable|string|max:100',
            'date' => 'required|date',
            'value' => 'required|numeric|min:0.01',
            'comment' => 'nullable|string',
            'file' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
        ]);

        // Upload de comprovante
        if ($request->hasFile('file')) {
            // Remove arquivo antigo
            if ($payment->file) {
                Storage::disk('public')->delete($payment->file);
            }
            $validated['file'] = $request->file('file')->store('expense-payments', 'public');
        }

        $payment->update($validated);

        return back()->with('success', 'Pagamento atualizado com sucesso!');
    }

    /**
     * Remove um pagamento
     */
    public function destroy(Expense $expense, ExpensePayment $payment)
    {
        // Remove comprovante se existir
        if ($payment->file) {
            Storage::disk('public')->delete($payment->file);
        }

        $payment->delete();

        return back()->with('success', 'Pagamento excluído com sucesso!');
    }
}
