<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\Expense;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Inertia\Inertia;

class FinancialStatementController extends Controller
{
    /**
     * Exibe a página de extrato financeiro (faturas pagas + despesas pagas)
     */
    public function index(Request $request)
    {
        $user = auth()->user();

        // Período padrão: mês atual
        $startDate = $request->get('start_date') 
            ? Carbon::parse($request->get('start_date'))->startOfDay()
            : now()->startOfMonth();
        $endDate = $request->get('end_date') 
            ? Carbon::parse($request->get('end_date'))->endOfDay()
            : now()->endOfMonth();

        // Get KPIs básicos
        $kpis = $this->calculateKPIs($user, $startDate, $endDate);

        return Inertia::render('admin/finances/Statement', [
            'initialData' => [
                'kpis' => $kpis,
                'dateStart' => $startDate->format('Y-m-d'),
                'dateEnd' => $endDate->format('Y-m-d'),
            ]
        ]);
    }

    /**
     * Retorna extrato financeiro em JSON (faturas pagas + despesas pagas)
     */
    public function listJson(Request $request)
    {
        $user = auth()->user();
        $isAdmin = $user->role === 'admin';
        
        // Se for admin sem company_id, busca TODAS as empresas
        // Se tiver company_id, busca apenas dessa empresa
        $companyIds = $isAdmin && !$user->company_id 
            ? \App\Models\Company::pluck('id')->toArray()
            : ($user->company_id ? [$user->company_id] : []);
        
        if (empty($companyIds)) {
            return response()->json([
                'data' => [],
                'current_page' => 1,
                'per_page' => 25,
                'total' => 0,
                'last_page' => 1,
            ]);
        }
        
        $perPage = (int) $request->input('per_page', 25);
        $page = (int) $request->input('page', 1);
        $type = $request->input('type', '');
        $search = $request->input('q', '');
        $startDate = $request->input('start_date', '');
        $endDate = $request->input('end_date', '');

        // Get paid invoices (status can be 'paid', 'pago' or 'Pago')
        $invoices = Invoice::whereIn('company_id', $companyIds)
            ->whereIn('status', ['paid', 'pago', 'Pago'])
            ->select('id', 'company_id', 'date', 'value', 'status', 'clientnote', 'type as invoice_type')
            ->get()
            ->map(function ($invoice) {
                return [
                    'id' => $invoice->id,
                    'type' => 'invoice',
                    'date' => $invoice->date,
                    'description' => $invoice->clientnote ?: "Invoice #{$invoice->id}",
                    'amount' => floatval($invoice->value),
                    'client_name' => 'N/A',
                    'invoice_type' => $invoice->invoice_type,
                ];
            });

        // Get paid expenses (status can be 'paid', 'pago' or 'Pago')
        $expenses = Expense::whereIn('company_id', $companyIds)
            ->whereIn('status', ['paid', 'pago', 'Pago'])
            ->with('payments')
            ->select('id', 'name', 'company_id', 'payment_limit_date', 'value', 'status')
            ->get()
            ->flatMap(function ($expense) {
                // If expense has payments, create entry for each payment
                if ($expense->payments && $expense->payments->count() > 0) {
                    return $expense->payments->map(function ($payment) use ($expense) {
                        return [
                            'id' => $expense->id,
                            'type' => 'expense',
                            'date' => $payment->date ?? $expense->payment_limit_date,
                            'description' => $expense->name ?: "Expense #{$expense->id}",
                            'amount' => floatval($payment->value ?? $expense->value),
                            'client_name' => null,
                        ];
                    });
                }
                // If no payments, return the expense itself
                return [[
                    'id' => $expense->id,
                    'type' => 'expense',
                    'date' => $expense->payment_limit_date,
                    'description' => $expense->name ?: "Expense #{$expense->id}",
                    'amount' => floatval($expense->value),
                    'client_name' => null,
                ]];
            });

        // Combine and sort by date
        $statement = $invoices->concat($expenses);

        // Apply filters
        if ($type) {
            $statement = $statement->filter(fn ($item) => $item['type'] === $type);
        }

        if ($search) {
            $searchLower = strtolower($search);
            $statement = $statement->filter(fn ($item) => 
                strpos(strtolower($item['description']), $searchLower) !== false ||
                strpos(strtolower($item['id']), $searchLower) !== false
            );
        }

        if ($startDate) {
            $start = Carbon::parse($startDate)->startOfDay();
            $statement = $statement->filter(fn ($item) => Carbon::parse($item['date'])->gte($start));
        }

        if ($endDate) {
            $end = Carbon::parse($endDate)->endOfDay();
            $statement = $statement->filter(fn ($item) => Carbon::parse($item['date'])->lte($end));
        }

        // Sort by date descending
        $statement = $statement->sortByDesc('date')->values();

        // Paginate
        $total = $statement->count();
        $lastPage = $perPage > 0 ? ceil($total / $perPage) : 1;
        
        if ($perPage > 0) {
            $statement = $statement->slice(($page - 1) * $perPage, $perPage);
        }

        return response()->json([
            'data' => $statement->values(),
            'current_page' => $page,
            'per_page' => $perPage,
            'total' => $total,
            'last_page' => $lastPage,
        ]);
    }

    /**
     * Calcula KPIs do período
     */
    private function calculateKPIs($user, $startDate, $endDate)
    {
        $isAdmin = $user->role === 'admin';
        
        // Se for admin sem company_id, busca TODAS as empresas
        $companyIds = $isAdmin && !$user->company_id 
            ? \App\Models\Company::pluck('id')->toArray()
            : ($user->company_id ? [$user->company_id] : []);

        if (empty($companyIds)) {
            return [
                'total_income' => 0,
                'total_expense' => 0,
                'balance' => 0,
                'income_count' => 0,
                'expense_count' => 0,
            ];
        }

        $totalIncome = Invoice::whereIn('company_id', $companyIds)
            ->whereIn('status', ['paid', 'pago', 'Pago'])
            ->whereBetween('date', [$startDate, $endDate])
            ->sum('value');

        $totalExpense = Expense::whereIn('company_id', $companyIds)
            ->whereIn('status', ['paid', 'pago', 'Pago'])
            ->whereBetween('payment_limit_date', [$startDate, $endDate])
            ->sum('value');

        $incomeCount = Invoice::whereIn('company_id', $companyIds)
            ->whereIn('status', ['paid', 'pago', 'Pago'])
            ->whereBetween('date', [$startDate, $endDate])
            ->count();

        $expenseCount = Expense::whereIn('company_id', $companyIds)
            ->whereIn('status', ['paid', 'pago', 'Pago'])
            ->whereBetween('payment_limit_date', [$startDate, $endDate])
            ->count();

        return [
            'total_income' => floatval($totalIncome),
            'total_expense' => floatval($totalExpense),
            'balance' => floatval($totalIncome - $totalExpense),
            'income_count' => $incomeCount,
            'expense_count' => $expenseCount,
        ];
    }
}
