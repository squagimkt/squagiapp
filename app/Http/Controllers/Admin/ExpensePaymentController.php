<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\ExpensePaymentResource;
use App\Models\Expense;
use App\Models\ExpensePayment;
use App\Models\ExpenseColabPayment;
use App\Models\ColabPayment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ExpensePaymentController extends Controller
{
    /**
     * Armazena um novo pagamento
     */
    public function store(Request $request, Expense $expense)
    {
        $this->authorize('update', $expense);
        $validated = $request->validate([
            'transaction_id' => 'nullable|string|max:100',
            'date' => 'required|date',
            'value' => 'required|numeric|min:0.01',
            'comment' => 'nullable|string',
            'file' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:15360',
            'payment_method' => 'nullable|in:pix,ted,boleto,cartao_credito,cartao_debito,dinheiro',
            'approved_by_user_id' => 'nullable|exists:users,id',
            'approved_at' => 'nullable|date',
        ]);

        $validated['expense_id'] = $expense->id;

        // Evitar pagamento acima do valor da despesa
        $alreadyPaid = (float) $expense->payments()->sum('value');
        if ($alreadyPaid + (float) $validated['value'] > (float) $expense->value) {
            return back()->withErrors(['value' => 'Pagamento excede o valor em aberto da despesa.']);
        }

        // Upload de comprovante with expense ID
        if ($request->hasFile('file')) {
            $validated['file'] = $request->file('file')->store("expenses/{$expense->id}/payments", 'public');
        }

        $payment = ExpensePayment::create($validated);

        // Se a despesa ficou totalmente paga, marcar ganhos relacionados como 'received'
        $expense->refresh();
        if ($expense->is_fully_paid) {
            $colabPaymentIds = ExpenseColabPayment::where('expense_id', $expense->id)
                ->pluck('colab_payment_id');
            if ($colabPaymentIds->isNotEmpty()) {
                ColabPayment::whereIn('id', $colabPaymentIds)->update(['status' => 'received']);
            }
        }

        return back()->with('success', 'Pagamento registrado com sucesso!');
    }

    /**
     * Atualiza um pagamento
     */
    public function update(Request $request, Expense $expense, ExpensePayment $payment)
    {
        $this->authorize('update', $expense);
        $validated = $request->validate([
            'transaction_id' => 'nullable|string|max:100',
            'date' => 'required|date',
            'value' => 'required|numeric|min:0.01',
            'comment' => 'nullable|string',
            'file' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:15360',
            'payment_method' => 'nullable|in:pix,ted,boleto,cartao_credito,cartao_debito,dinheiro',
            'approved_by_user_id' => 'nullable|exists:users,id',
            'approved_at' => 'nullable|date',
        ]);

        // Evitar pagamento acima do valor da despesa (desconsiderando o pagamento atual)
        $alreadyPaid = (float) $expense->payments()->where('id', '!=', $payment->id)->sum('value');
        if ($alreadyPaid + (float) $validated['value'] > (float) $expense->value) {
            return back()->withErrors(['value' => 'Pagamento excede o valor em aberto da despesa.']);
        }

        // Upload de comprovante with expense ID
        if ($request->hasFile('file')) {
            // Remove arquivo antigo
            if ($payment->file) {
                Storage::disk('public')->delete($payment->file);
            }
            $validated['file'] = $request->file('file')->store("expenses/{$expense->id}/payments", 'public');
        }

        $payment->update($validated);

        // Se a despesa ficou totalmente paga, marcar ganhos relacionados como 'received'
        $expense->refresh();
        if ($expense->is_fully_paid) {
            $colabPaymentIds = ExpenseColabPayment::where('expense_id', $expense->id)
                ->pluck('colab_payment_id');
            if ($colabPaymentIds->isNotEmpty()) {
                ColabPayment::whereIn('id', $colabPaymentIds)->update(['status' => 'received']);
            }
        }

        return back()->with('success', 'Pagamento atualizado com sucesso!');
    }

    /**
     * Remove um pagamento
     */
    public function destroy(Expense $expense, ExpensePayment $payment)
    {
        $this->authorize('update', $expense);
        // Remove comprovante se existir
        if ($payment->file) {
            Storage::disk('public')->delete($payment->file);
        }

        $payment->delete();

        return back()->with('success', 'Pagamento excluído com sucesso!');
    }
}
