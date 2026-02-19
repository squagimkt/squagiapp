<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\InvoicePayment;
use App\Models\Expense;
use App\Models\Lead;
use App\Models\Estimate;
use App\Models\EstimateItem;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\DB;

class ReportsController extends Controller
{
    /**
     * Exibe a página de relatórios financeiros
     */
    public function index(Request $request)
    {
        $user = auth()->user();
        $companyId = $user->company_id;
        $isAdmin = $user->role === 'admin';
        $isSystemReport = $isAdmin && !$companyId;
        
        // Verificar se está solicitando comparativo anual
        $requestedGranularity = $request->get('granularity');
        
        // Se for admin sem empresa associada, gera relatório do SISTEMA (todas as empresas)
        // Se tiver company_id, gera relatório específico da empresa
        // Se for user/colab sem company_id, retorna erro
        
        // Período padrão: mês atual
        $startDate = $request->get('start_date') 
            ? Carbon::parse($request->get('start_date'))->startOfDay()
            : now()->startOfMonth();
        $endDate = $request->get('end_date') 
            ? Carbon::parse($request->get('end_date'))->endOfDay()
            : now()->endOfMonth();

        // Determina a granularidade dos dados baseado no período
        $periodDays = $startDate->diffInDays($endDate);
        $granularity = $this->determineGranularity($periodDays);

        // Dados para comparativo mensal
        // Se foi requisitado granularidade anual, sempre retornar dados dos últimos 5 anos
        if ($requestedGranularity === 'year') {
            $monthlyComparison = $this->getYearlyComparison($companyId, $startDate, $endDate);
        } else {
            $monthlyComparison = $this->getMonthlyComparison($companyId, $startDate, $endDate);
        }
        
        // Tendência de receita vs despesa
        $revenueTrend = $this->getRevenueTrend($companyId, $startDate, $endDate);
        
        // Distribuição por categoria
        $expenseDistribution = $this->getExpenseDistribution($companyId, $startDate, $endDate);
        
        // Top clientes (maiores faturamentos)
        $topClients = $this->getTopClients($companyId, $startDate, $endDate);
        
        // Top despesas
        $topExpenses = $this->getTopExpenses($companyId, $startDate, $endDate);
        
        // KPIs principais
        $kpis = $this->calculateKPIs($companyId, $startDate, $endDate);
        
        // Faturas e despesas recentes
        $recentInvoices = $this->getRecentInvoices($companyId, $startDate, $endDate, 5);
        $recentExpenses = $this->getRecentExpenses($companyId, $startDate, $endDate, 5);
        
        // Faturas pendentes
        $pendingInvoices = $this->getPendingInvoices($companyId);
        
        // Análise de leads convertidos
        $leadConversion = $this->getLeadConversion($companyId, $startDate, $endDate);
        
        // Fluxo de caixa mensal
        $cashFlow = $this->getCashFlow($companyId, $startDate, $endDate);

        // Comparação anual de ganhos
        $yearComparison = $this->getYearComparison($companyId);

        // ===== NOVO: Dashboard Completo =====
        $base = $this->getBaseMetrics($companyId, $startDate, $endDate);
        $geral = $this->getGeralMetrics($companyId, $startDate, $endDate);
        $leads = $this->getLeadsMetrics($companyId, $startDate, $endDate);
        $orcamentos = $this->getOrcamentosMetrics($companyId, $startDate, $endDate);
        $assinatura = $this->getAssinaturaMetrics($companyId, $startDate, $endDate);
        $grafico = $this->getGraficoMensalAtual($companyId, $startDate, $endDate);

        return Inertia::render('admin/reports/FinancialReports', [
            'monthlyComparison' => $monthlyComparison,
            'revenueTrend' => $revenueTrend,
            'expenseDistribution' => $expenseDistribution,
            'topClients' => $topClients,
            'topExpenses' => $topExpenses,
            'kpis' => $kpis,
            'recentInvoices' => $recentInvoices,
            'recentExpenses' => $recentExpenses,
            'pendingInvoices' => $pendingInvoices,
            'leadConversion' => $leadConversion,
            'cashFlow' => $cashFlow,
            'yearComparison' => $yearComparison,
            'isSystemReport' => $isSystemReport,
            'companyId' => $companyId,
            'filters' => [
                'start_date' => $startDate->format('Y-m-d'),
                'end_date' => $endDate->format('Y-m-d'),
            ],
            'granularity' => $granularity,
            // ===== NOVO: Dashboard Completo =====
            'base' => $base,
            'geral' => $geral,
            'leads' => $leads,
            'orcamentos' => $orcamentos,
            'assinatura' => $assinatura,
            'grafico' => $grafico,
        ]);
    }

    /**
     * Determina a granularidade (dia, semana, mês) baseado no período em dias
     */
    private function determineGranularity(int $days): string
    {
        if ($days <= 1) {
            return 'hour'; // Se é apenas um dia, mostra por hora
        } elseif ($days <= 7) {
            return 'day'; // Se é uma semana ou menos, mostra por dia
        } elseif ($days <= 90) {
            return 'day'; // Se é até 90 dias, mostra por dia
        } else {
            return 'week'; // Se é mais de 90 dias, mostra por semana
        }
    }

    /**
     * Helper: Aplica filtro de company_id se fornecido
     * Retorna query sem modificação se $companyId for null (relatório do sistema)
     */
    private function applyCompanyFilter($query, $companyId)
    {
        if ($companyId !== null) {
            return $query->where('company_id', $companyId);
        }
        return $query;
    }

    /**
     * Helper: Aplica filtro de company_id em InvoicePayment
     * Para pagamentos, precisa usar payer_company_id
     */
    private function applyCompanyFilterPayments($query, $companyId)
    {
        if ($companyId !== null) {
            return $query->where('payer_company_id', $companyId);
        }
        return $query;
    }

    /**
     * Comparativo mensal: Pagamentos Recebidos, Despesa e Margem
     * Para períodos curtos (< 35 dias), agrupa por dia
     * Para períodos longos (35-500 dias), agrupa por mês
     * Para períodos muito longos (> 500 dias), agrupa por ano
     */
    private function getMonthlyComparison($companyId, $startDate, $endDate)
    {
        $daysDiff = $startDate->diffInDays($endDate);
        
        // Se o período é muito curto (menos de 7 dias), mostrar por dia
        if ($daysDiff < 7) {
            return $this->getDailyComparison($companyId, $startDate, $endDate);
        }

        // Se o período é de 7 a 90 dias, agrupar por semana
        if ($daysDiff >= 7 && $daysDiff <= 90) {
            return $this->getWeeklyComparison($companyId, $startDate, $endDate);
        }

        // Se o período é muito longo (mais de 500 dias), agrupar por ano
        if ($daysDiff > 500) {
            return $this->getYearlyComparison($companyId, $startDate, $endDate);
        }

        // Para períodos médios (91-500 dias), agrupar por mês
        $payments = $this->applyCompanyFilterPayments(InvoicePayment::query(), $companyId)
            ->whereDate('date', '>=', $startDate)
            ->whereDate('date', '<=', $endDate)
            ->selectRaw("DATE_FORMAT(date, '%Y-%m') as month, SUM(value) as revenue")
            ->groupBy(DB::raw("DATE_FORMAT(date, '%Y-%m')"))
            ->orderBy('month')
            ->get()
            ->keyBy('month');

        $expenses = $this->applyCompanyFilter(Expense::query(), $companyId)
            ->whereDate('created_at', '>=', $startDate)
            ->whereDate('created_at', '<=', $endDate)
            ->selectRaw("DATE_FORMAT(created_at, '%Y-%m') as month, SUM(value) as total")
            ->groupBy(DB::raw("DATE_FORMAT(created_at, '%Y-%m')"))
            ->orderBy('month')
            ->get()
            ->keyBy('month');

        // ✅ NOVO: Buscar dados do ano anterior (mesmo período)
        $previousYearStartDate = $startDate->copy()->subYear();
        $previousYearEndDate = $endDate->copy()->subYear();

        $previousYearPayments = $this->applyCompanyFilterPayments(InvoicePayment::query(), $companyId)
            ->whereDate('date', '>=', $previousYearStartDate)
            ->whereDate('date', '<=', $previousYearEndDate)
            ->selectRaw("DATE_FORMAT(date, '%Y-%m') as month, SUM(value) as revenue")
            ->groupBy(DB::raw("DATE_FORMAT(date, '%Y-%m')"))
            ->get();

        $previousYearExpenses = $this->applyCompanyFilter(Expense::query(), $companyId)
            ->whereDate('created_at', '>=', $previousYearStartDate)
            ->whereDate('created_at', '<=', $previousYearEndDate)
            ->selectRaw("DATE_FORMAT(created_at, '%Y-%m') as month, SUM(value) as total")
            ->groupBy(DB::raw("DATE_FORMAT(created_at, '%Y-%m')"))
            ->get();

        // Agrupar dados do ano anterior por mês
        $previousYearPaymentsMap = [];
        $previousYearExpensesMap = [];
        
        foreach ($previousYearPayments as $payment) {
            // Converter para o mês do ano atual para comparação
            $monthInCurrentYear = Carbon::createFromFormat('Y-m', $payment->month)->addYear()->format('Y-m');
            $previousYearPaymentsMap[$monthInCurrentYear] = $payment->revenue;
        }

        foreach ($previousYearExpenses as $expense) {
            // Converter para o mês do ano atual para comparação
            $monthInCurrentYear = Carbon::createFromFormat('Y-m', $expense->month)->addYear()->format('Y-m');
            $previousYearExpensesMap[$monthInCurrentYear] = $expense->total;
        }

        // Gerar todos os meses no período
        $months = [];
        $current = $startDate->copy()->startOfMonth();
        
        // Meses em português
        $monthNames = [
            1 => 'Jan', 2 => 'Fev', 3 => 'Mar', 4 => 'Abr',
            5 => 'Mai', 6 => 'Jun', 7 => 'Jul', 8 => 'Ago',
            9 => 'Set', 10 => 'Out', 11 => 'Nov', 12 => 'Dez'
        ];
        
        while ($current <= $endDate) {
            $monthKey = $current->format('Y-m');
            $monthName = $monthNames[$current->month];
            
            $currentRevenue = (float)($payments[$monthKey]->revenue ?? 0);
            $currentExpense = (float)($expenses[$monthKey]->total ?? 0);
            $previousYearRevenue = (float)($previousYearPaymentsMap[$monthKey] ?? 0);
            $previousYearExpense = (float)($previousYearExpensesMap[$monthKey] ?? 0);
            
            // Calcular taxa de crescimento
            $growthRate = $previousYearRevenue > 0 
                ? (($currentRevenue - $previousYearRevenue) / $previousYearRevenue) * 100 
                : 0;
            
            $months[] = [
                'month' => $monthName . '/' . $current->format('Y'),
                'fullMonth' => $current->format('Y-m-d'),
                'revenue' => $currentRevenue,
                'expense' => $currentExpense,
                'margin' => $currentRevenue - $currentExpense,
                // ✅ NOVO: Dados do ano anterior para projeção
                'previousYearRevenue' => $previousYearRevenue,
                'previousYearExpense' => $previousYearExpense,
                'previousYearMargin' => $previousYearRevenue - $previousYearExpense,
                'growthRate' => round($growthRate, 2),
            ];
            $current->addMonth();
        }

        return $months;
    }

    /**
     * Comparativo diário: para períodos curtos (< 35 dias)
     */
    private function getDailyComparison($companyId, $startDate, $endDate)
    {
        $days = [];
        $current = $startDate->copy();

        while ($current <= $endDate) {
            $dayKey = $current->format('Y-m-d');

            $revenue = $this->applyCompanyFilterPayments(InvoicePayment::query(), $companyId)
                ->whereDate('date', $dayKey)
                ->sum('value') ?? 0;

            $expense = $this->applyCompanyFilter(Expense::query(), $companyId)
                ->whereDate('created_at', $dayKey)
                ->sum('value') ?? 0;

            $days[] = [
                'month' => $current->format('d/m'),
                'fullMonth' => $dayKey,
                'revenue' => (float)$revenue,
                'expense' => (float)$expense,
                'margin' => (float)$revenue - (float)$expense,
            ];

            $current->addDay();
        }

        return $days;
    }

    /**
     * Comparativo semanal: para períodos de 7 a 90 dias
     * Agrupa dados por semana (segunda a domingo)
     */
    private function getWeeklyComparison($companyId, $startDate, $endDate)
    {
        $weeks = [];
        
        // Encontrar o início da primeira semana (segunda-feira)
        $current = $startDate->copy();
        $dayOfWeek = $current->dayOfWeek; // 0 = domingo, 1 = segunda, etc
        
        // Se não começar na segunda (1), voltar até a segunda anterior
        if ($dayOfWeek !== 1) {
            $daysToGoBack = $dayOfWeek === 0 ? 6 : $dayOfWeek - 1;
            $current->subDays($daysToGoBack);
        }
        
        // Gerar semanas até a data final
        while ($current <= $endDate) {
            $weekStart = $current->copy();
            $weekEnd = $current->copy()->addDays(6);
            
            // Limitar a última semana à data final
            if ($weekEnd > $endDate) {
                $weekEnd = $endDate->copy();
            }

            $revenue = $this->applyCompanyFilterPayments(InvoicePayment::query(), $companyId)
                ->whereBetween('date', [$weekStart->startOfDay(), $weekEnd->endOfDay()])
                ->sum('value') ?? 0;

            $expense = $this->applyCompanyFilter(Expense::query(), $companyId)
                ->whereBetween('created_at', [$weekStart->startOfDay(), $weekEnd->endOfDay()])
                ->sum('value') ?? 0;

            $weeks[] = [
                'month' => $weekStart->format('d/m/y') . ' - ' . $weekEnd->format('d/m/y'),
                'fullMonth' => $weekStart->format('Y-m-d'),
                'revenue' => (float)$revenue,
                'expense' => (float)$expense,
                'margin' => (float)$revenue - (float)$expense,
            ];

            $current->addDays(7);
        }

        return $weeks;
    }

    /**
     * Comparativo anual: busca dados a partir de 2021 e retorna os últimos 5 anos
     * Busca: a partir de 2021 até ano_atual
     * Retorna: (ano_atual - 4) até ano_atual (sempre os últimos 5 anos)
     * Exemplo em 2025: busca 2021-2025, mostra 2021, 2022, 2023, 2024, 2025
     * Exemplo em 2026: busca 2021-2026, mostra 2022, 2023, 2024, 2025, 2026
     */
    private function getYearlyComparison($companyId, $startDate = null, $endDate = null)
    {
        $now = Carbon::now();
        $currentYear = (int)$now->format('Y');
        $displayStartYear = $currentYear - 4; // Sempre mostrar últimos 5 anos
        
        // Buscar dados a partir de 2021 até hoje
        $queryStartDate = Carbon::createFromDate(2021, 1, 1)->startOfDay();
        $queryEndDate = $now->copy()->endOfDay();

        $payments = $this->applyCompanyFilterPayments(InvoicePayment::query(), $companyId)
            ->whereDate('date', '>=', $queryStartDate)
            ->whereDate('date', '<=', $queryEndDate)
            ->selectRaw("DATE_FORMAT(date, '%Y') as year, SUM(value) as revenue")
            ->groupBy(DB::raw("DATE_FORMAT(date, '%Y')"))
            ->orderBy('year')
            ->get()
            ->keyBy('year');

        $expenses = $this->applyCompanyFilter(Expense::query(), $companyId)
            ->whereDate('created_at', '>=', $queryStartDate)
            ->whereDate('created_at', '<=', $queryEndDate)
            ->selectRaw("DATE_FORMAT(created_at, '%Y') as year, SUM(value) as total")
            ->groupBy(DB::raw("DATE_FORMAT(created_at, '%Y')"))
            ->orderBy('year')
            ->get()
            ->keyBy('year');

        // Retornar: últimos 5 anos (displayStartYear até currentYear)
        $years = [];
        for ($year = $displayStartYear; $year <= $currentYear; $year++) {
            $yearKey = (string)$year;
            $years[] = [
                'month' => $yearKey,
                'fullMonth' => Carbon::createFromDate($year, 1, 1)->format('Y-01-01'),
                'revenue' => (float)($payments[$yearKey]->revenue ?? 0),
                'expense' => (float)($expenses[$yearKey]->total ?? 0),
                'margin' => (float)($payments[$yearKey]->revenue ?? 0) - (float)($expenses[$yearKey]->total ?? 0),
            ];
        }

        return $years;
    }

    /**
     * Tendência de pagamentos recebidos vs despesa (diária ou semanal)
     */
    private function getRevenueTrend($companyId, $startDate, $endDate)
    {
        $daysDiff = $startDate->diffInDays($endDate);
        $groupByDays = $daysDiff > 90 ? 7 : 1; // Semanal se > 90 dias

        // Abordagem simplificada: iterar pelos dias/semanas
        $trend = [];
        $current = $startDate->copy();
        
        while ($current <= $endDate) {
            $periodStart = $current->copy();
            $periodEnd = $groupByDays === 7 
                ? $current->copy()->addDays(6) 
                : $current->copy();

            // Garantir que não ultrapasse a data final
            if ($periodEnd > $endDate) {
                $periodEnd = $endDate->copy();
            }

            $totalRevenue = $this->applyCompanyFilterPayments(InvoicePayment::query(), $companyId)
                ->whereBetween('date', [$periodStart->startOfDay(), $periodEnd->endOfDay()])
                ->sum('value');
                
            $totalExpense = $this->applyCompanyFilter(Expense::query(), $companyId)
                ->whereBetween('created_at', [$periodStart->startOfDay(), $periodEnd->endOfDay()])
                ->sum('value');

            $trend[] = [
                'date' => $groupByDays === 7 
                    ? $periodStart->format('d/m') . ' - ' . $periodEnd->format('d/m')
                    : $current->format('d/m'),
                'revenue' => (float)$totalRevenue,
                'expense' => (float)$totalExpense,
                'profit' => (float)$totalRevenue - (float)$totalExpense,
            ];

            if ($groupByDays === 7) {
                $current->addDays(7);
            } else {
                $current->addDay();
            }
        }

        return $trend;
    }

    /**
     * Distribuição de despesas por categoria
     */
    private function getExpenseDistribution($companyId, $startDate, $endDate)
    {
        $distribution = $this->applyCompanyFilter(Expense::query(), $companyId)
            ->whereDate('expenses.created_at', '>=', $startDate)
            ->whereDate('expenses.created_at', '<=', $endDate)
            ->join('expense_categories', 'expenses.category_id', '=', 'expense_categories.id')
            ->selectRaw('expense_categories.name, SUM(expenses.value) as total')
            ->groupBy('expense_categories.id', 'expense_categories.name')
            ->orderBy('total', 'DESC')
            ->get()
            ->map(fn($item) => [
                'name' => $item->name,
                'value' => (float)$item->total,
            ])
            ->toArray();

        return $distribution;
    }

    /**
     * Top clientes por faturamento
     */
    private function getTopClients($companyId, $startDate, $endDate)
    {
        return $this->applyCompanyFilter(Invoice::query(), $companyId)
            ->whereDate('created_at', '>=', $startDate)
            ->whereDate('created_at', '<=', $endDate)
            ->with('lead')
            ->selectRaw('lead_id, SUM(total) as total, COUNT(*) as count')
            ->groupBy('lead_id')
            ->orderBy('total', 'DESC')
            ->limit(10)
            ->get()
            ->map(fn($invoice) => [
                'client' => $invoice->lead?->name ?? 'Sem cliente',
                'email' => $invoice->lead?->email ?? '-',
                'invoices' => $invoice->count,
                'total' => (float)$invoice->total,
            ])
            ->toArray();
    }

    /**
     * Top despesas
     */
    private function getTopExpenses($companyId, $startDate, $endDate)
    {
        return $this->applyCompanyFilter(Expense::query(), $companyId)
            ->whereDate('expenses.created_at', '>=', $startDate)
            ->whereDate('expenses.created_at', '<=', $endDate)
            ->join('expense_categories', 'expenses.category_id', '=', 'expense_categories.id')
            ->selectRaw('expense_categories.name, expenses.name as expense_name, expenses.value, expenses.created_at')
            ->orderBy('expenses.value', 'DESC')
            ->limit(10)
            ->get()
            ->map(fn($expense) => [
                'category' => $expense->name,
                'description' => $expense->expense_name ?? '-',
                'value' => (float)$expense->value,
                'date' => $expense->created_at->format('d/m/Y'),
            ])
            ->toArray();
    }

    /**
     * KPIs principais - baseados em Pagamentos Recebidos
     * IMPORTANTE: Sempre usar invoice_payments.date para recebimentos
     * e invoices.date para emissões de faturas
     */
    private function calculateKPIs($companyId, $startDate, $endDate)
    {
        // Total de receita (pagamentos recebidos) - usa invoice_payments.date
        $totalRevenue = $this->applyCompanyFilterPayments(InvoicePayment::query(), $companyId)
            ->whereDate('date', '>=', $startDate)
            ->whereDate('date', '<=', $endDate)
            ->sum('value');

        // Total de despesas
        $totalExpense = $this->applyCompanyFilter(Expense::query(), $companyId)
            ->whereDate('created_at', '>=', $startDate)
            ->whereDate('created_at', '<=', $endDate)
            ->sum('value');

        // Quantidade de faturas pagas
        $invoiceCount = $this->applyCompanyFilterPayments(InvoicePayment::query(), $companyId)
            ->whereDate('date', '>=', $startDate)
            ->whereDate('date', '<=', $endDate)
            ->count();

        // Total faturado (todas as faturas emitidas no período)
        $totalFaturado = $this->applyCompanyFilter(Invoice::query(), $companyId)
            ->whereDate('date', '>=', $startDate)
            ->whereDate('date', '<=', $endDate)
            ->sum('total');

        // Total recebido (pagamentos)
        $totalRecebido = $totalRevenue;

        // Orçamentos aprovados
        $estimateValue = EstimateItem::whereHas('estimate', function ($query) use ($companyId, $startDate, $endDate) {
            $baseQuery = $query->where('status', 'approved')
                ->whereDate('created_at', '>=', $startDate)
                ->whereDate('created_at', '<=', $endDate);
            
            if ($companyId !== null) {
                $baseQuery->where('company_id', $companyId);
            }
            
            return $baseQuery;
        })
        ->selectRaw('SUM(value) as total')
        ->first()?->total ?? 0;

        // Leads totais no período - por enquanto retornar 0 pois não há campo status
        $totalLeads = 0;
        $convertedLeads = 0;
        $conversionRate = 0;

        $profit = $totalRevenue - $totalExpense;
        $margin = $totalRevenue > 0 ? ($profit / $totalRevenue) * 100 : 0;

        return [
            'totalRevenue' => (float)$totalRevenue,
            'totalExpense' => (float)$totalExpense,
            'profit' => (float)$profit,
            'margin' => round($margin, 2),
            'invoiceCount' => $invoiceCount,
            'expenseCount' => 0,
            'averageInvoice' => $invoiceCount > 0 ? (float)($totalRevenue / $invoiceCount) : 0,
            'paidInvoices' => (float)$totalRecebido,
            'pendingValue' => $totalFaturado - $totalRecebido,
            'approvedEstimates' => (float)$estimateValue,
            'profitMarginPercent' => round($margin, 2),
            'faturado' => (float)$totalFaturado,
            'recebido' => (float)$totalRecebido,
            'totalLeads' => $totalLeads,
            'convertidosLeads' => $convertedLeads,
            'taxaConversao' => $conversionRate,
            'orcamentosAprovados' => (float)$estimateValue,
        ];
    }

    /**
     * Faturas recentes
     */
    private function getRecentInvoices($companyId, $startDate, $endDate, $limit = 5)
    {
        return $this->applyCompanyFilter(Invoice::query(), $companyId)
            ->whereDate('created_at', '>=', $startDate)
            ->whereDate('created_at', '<=', $endDate)
            ->with('company', 'clientCompany', 'lead', 'payments')
            ->orderBy('created_at', 'DESC')
            ->limit($limit)
            ->get()
            ->map(fn($invoice) => [
                'id' => $invoice->id,
                'hash' => $invoice->hash,
                'client' => $invoice->clientCompany?->name ?? $invoice->company?->name ?? $invoice->lead?->name ?? 'Sem cliente',
                'status' => $invoice->status,
                'total' => (float)$invoice->total,
                'paid' => (float)$invoice->payments->sum('value'),
                'created_at' => $invoice->created_at->format('d/m/Y'),
            ])
            ->toArray();
    }

    /**
     * Despesas recentes
     */
    private function getRecentExpenses($companyId, $startDate, $endDate, $limit = 5)
    {
        return $this->applyCompanyFilter(Expense::query(), $companyId)
            ->whereDate('created_at', '>=', $startDate)
            ->whereDate('created_at', '<=', $endDate)
            ->with('category')
            ->orderBy('created_at', 'DESC')
            ->limit($limit)
            ->get()
            ->map(fn($expense) => [
                'id' => $expense->id,
                'category_name' => $expense->category?->name ?? 'Sem categoria',
                'description' => $expense->name ?? '-',
                'status' => $expense->status,
                'value' => (float)$expense->value,
                'created_at' => $expense->created_at->format('d/m/Y'),
            ])
            ->toArray();
    }

    /**
     * Faturas pendentes de pagamento
     */
    private function getPendingInvoices($companyId)
    {
        return $this->applyCompanyFilter(Invoice::query(), $companyId)
            ->whereIn('status', ['pending', 'partially_paid'])
            ->with('lead', 'payments')
            ->orderBy('duedate', 'ASC')
            ->limit(10)
            ->get()
            ->map(fn($invoice) => [
                'id' => $invoice->id,
                'hash' => $invoice->hash,
                'client' => $invoice->lead?->name ?? 'Sem cliente',
                'total' => (float)$invoice->total,
                'paid' => (float)$invoice->payments->sum('value'),
                'pending' => (float)($invoice->total - $invoice->payments->sum('value')),
                'due_date' => $invoice->duedate ? $invoice->duedate->format('d/m/Y') : '-',
                'days_overdue' => $invoice->duedate && $invoice->duedate < now() ? (int)now()->diffInDays($invoice->duedate) : 0,
            ])
            ->toArray();
    }

    /**
     * Taxa de conversão de leads
     */
    private function getLeadConversion($companyId, $startDate, $endDate)
    {
        $totalLeads = $this->applyCompanyFilter(Lead::query(), $companyId)
            ->whereDate('created_at', '>=', $startDate)
            ->whereDate('created_at', '<=', $endDate)
            ->count();

        $convertedLeads = $this->applyCompanyFilter(Lead::query(), $companyId)
            ->where('stage_id', '!=', null)
            ->whereDate('created_at', '>=', $startDate)
            ->whereDate('created_at', '<=', $endDate)
            ->distinct('id')
            ->count();

        $conversioRate = $totalLeads > 0 ? ($convertedLeads / $totalLeads) * 100 : 0;

        return [
            'totalLeads' => $totalLeads,
            'convertedLeads' => $convertedLeads,
            'conversionRate' => round($conversioRate, 2),
        ];
    }

    /**
     * Fluxo de caixa mensal (Pagamentos Recebidos - Despesa)
     */
    private function getCashFlow($companyId, $startDate, $endDate)
    {
        $months = [];
        $current = $startDate->copy()->startOfMonth();
        
        while ($current <= $endDate) {
            $monthStart = $current->copy()->startOfMonth();
            $monthEnd = $current->copy()->endOfMonth();

            $revenue = $this->applyCompanyFilterPayments(InvoicePayment::query(), $companyId)
                ->whereDate('date', '>=', $monthStart)
                ->whereDate('date', '<=', $monthEnd)
                ->sum('value');

            $expense = $this->applyCompanyFilter(Expense::query(), $companyId)
                ->whereDate('created_at', '>=', $monthStart)
                ->whereDate('created_at', '<=', $monthEnd)
                ->sum('value');

            $months[] = [
                'month' => $current->format('M/Y'),
                'revenue' => (float)$revenue,
                'expense' => (float)$expense,
                'balance' => (float)($revenue - $expense),
            ];

            $current->addMonth();
        }

        return $months;
    }

    /**
     * Obtém comparação de ganhos entre anos
     * Retorna receita, despesa e ganho para cada ano com dados
     */
    private function getYearComparison($companyId)
    {
        // Buscar anos com dados
        $paymentsQuery = InvoicePayment::query();
        $expensesQuery = Expense::query();

        $paymentsQuery = $this->applyCompanyFilterPayments($paymentsQuery, $companyId);
        $expensesQuery = $this->applyCompanyFilter($expensesQuery, $companyId);

        // Obter anos disponíveis nos pagamentos
        $yearsWithPayments = $paymentsQuery
            ->selectRaw('YEAR(date) as year')
            ->distinct()
            ->orderByRaw('YEAR(date) DESC')
            ->pluck('year')
            ->toArray();

        // Obter anos disponíveis nas despesas
        $yearsWithExpenses = $expensesQuery
            ->selectRaw('YEAR(created_at) as year')
            ->distinct()
            ->orderByRaw('YEAR(created_at) DESC')
            ->pluck('year')
            ->toArray();

        // Combinar e ordenar anos únicos
        $allYears = array_unique(array_merge($yearsWithPayments, $yearsWithExpenses));
        rsort($allYears);

        // Limitar a últimos 5 anos para não sobrecarregar
        $years = array_slice($allYears, 0, 5);

        $comparison = [];

        foreach ($years as $year) {
            // Receita do ano
            $revenue = $this->getYearRevenue($companyId, $year);

            // Despesa do ano
            $expense = $this->getYearExpense($companyId, $year);

            // Ganho líquido
            $profit = $revenue - $expense;

            $comparison[] = [
                'year' => $year,
                'revenue' => (float)$revenue,
                'expense' => (float)$expense,
                'profit' => (float)$profit,
                'percentage_change' => 0, // Será calculado no frontend
            ];
        }

        return $comparison;
    }

    /**
     * Obter receita total de um ano
     */
    private function getYearRevenue($companyId, $year)
    {
        $query = InvoicePayment::whereBetween('date', [
            Carbon::createFromDate($year, 1, 1)->startOfDay(),
            Carbon::createFromDate($year, 12, 31)->endOfDay(),
        ]);

        $query = $this->applyCompanyFilterPayments($query, $companyId);

        return $query->sum('value') ?? 0;
    }

    /**
     * Obter despesa total de um ano
     */
    private function getYearExpense($companyId, $year)
    {
        $query = Expense::whereBetween('created_at', [
            Carbon::createFromDate($year, 1, 1)->startOfDay(),
            Carbon::createFromDate($year, 12, 31)->endOfDay(),
        ]);

        $query = $this->applyCompanyFilter($query, $companyId);

        return $query->sum('value') ?? 0;
    }

    /**
     * Dashboard Completo - Todas as métricas solicitadas
     */
    /**
     * Métricas Base
     * Receita total, Despesa total, Lucro líquido, Ticket médio
     */
    private function getBaseMetrics($companyId, $startDate, $endDate)
    {
        // Faturas pagas
        $receitaTotal = $this->applyCompanyFilter(Invoice::query(), $companyId)
            ->where('status', 'paid')
            ->whereDate('date', '>=', $startDate)
            ->whereDate('date', '<=', $endDate)
            ->sum('total');

        // Despesas pagas
        $despesaTotal = $this->applyCompanyFilter(Expense::query(), $companyId)
            ->where('status', 'paid')
            ->whereDate('created_at', '>=', $startDate)
            ->whereDate('created_at', '<=', $endDate)
            ->sum('value');

        $lucroLiquido = $receitaTotal - $despesaTotal;

        // Ticket médio = faturamento pago total ÷ quantidade de faturas pagas
        $faturasOagas = $this->applyCompanyFilter(Invoice::query(), $companyId)
            ->where('status', 'paid')
            ->whereDate('date', '>=', $startDate)
            ->whereDate('date', '<=', $endDate)
            ->count();

        $ticketMedio = $faturasOagas > 0 ? $receitaTotal / $faturasOagas : 0;

        return [
            'receita_total' => (float)$receitaTotal,
            'despesa_total' => (float)$despesaTotal,
            'lucro_liquido' => (float)$lucroLiquido,
            'ticket_medio' => (float)$ticketMedio,
        ];
    }

    /**
     * Métricas Geral
     * Faturado, Recebido, Pendente, Cancelado
     */
    private function getGeralMetrics($companyId, $startDate, $endDate)
    {
        // Faturado (todas faturas independente do status)
        $faturado = $this->applyCompanyFilter(Invoice::query(), $companyId)
            ->whereDate('date', '>=', $startDate)
            ->whereDate('date', '<=', $endDate)
            ->sum('total');

        // Recebido (faturas status pago)
        $recebido = $this->applyCompanyFilter(Invoice::query(), $companyId)
            ->where('status', 'paid')
            ->whereDate('date', '>=', $startDate)
            ->whereDate('date', '<=', $endDate)
            ->sum('total');

        // Pendente (fatura em aberto ou atrasado)
        $pendente = $this->applyCompanyFilter(Invoice::query(), $companyId)
            ->whereIn('status', ['pending', 'overdue'])
            ->whereDate('date', '>=', $startDate)
            ->whereDate('date', '<=', $endDate)
            ->sum('total');

        // Cancelado (fatura cancelada)
        $cancelado = $this->applyCompanyFilter(Invoice::query(), $companyId)
            ->where('status', 'canceled')
            ->whereDate('date', '>=', $startDate)
            ->whereDate('date', '<=', $endDate)
            ->sum('total');

        return [
            'faturado' => (float)$faturado,
            'recebido' => (float)$recebido,
            'pendente' => (float)$pendente,
            'cancelado' => (float)$cancelado,
        ];
    }

    /**
     * Métricas Leads
     * Total de leads, Convertidos, Taxa de conversão
     */
    private function getLeadsMetrics($companyId, $startDate, $endDate)
    {
        // Total de leads criados no período
        $totalLeads = $this->applyCompanyFilter(Lead::query(), $companyId)
            ->whereDate('created_at', '>=', $startDate)
            ->whereDate('created_at', '<=', $endDate)
            ->count();

        // Convertidos no período (converted = true)
        $convertidos = $this->applyCompanyFilter(Lead::query(), $companyId)
            ->where('converted', true)
            ->whereDate('created_at', '>=', $startDate)
            ->whereDate('created_at', '<=', $endDate)
            ->count();

        // Taxa de conversão
        $taxa = $totalLeads > 0 ? ($convertidos / $totalLeads) * 100 : 0;

        return [
            'total' => $totalLeads,
            'convertidos' => $convertidos,
            'taxa' => round($taxa, 2),
        ];
    }

    /**
     * Métricas Orçamentos
     * Total (pendente), Aceitos, Ticket médio
     */
    private function getOrcamentosMetrics($companyId, $startDate, $endDate)
    {
        // Total = orçamentos pendente
        $total = $this->applyCompanyFilter(Estimate::query(), $companyId)
            ->where('status', 'pending')
            ->whereDate('created_at', '>=', $startDate)
            ->whereDate('created_at', '<=', $endDate)
            ->count();

        // Aceitos
        $aceitos = $this->applyCompanyFilter(Estimate::query(), $companyId)
            ->where('status', 'approved')
            ->whereDate('created_at', '>=', $startDate)
            ->whereDate('created_at', '<=', $endDate)
            ->count();

        // Ticket médio dos aceitos
        $valorAceitos = $this->applyCompanyFilter(Estimate::query(), $companyId)
            ->where('status', 'approved')
            ->whereDate('created_at', '>=', $startDate)
            ->whereDate('created_at', '<=', $endDate)
            ->sum('total');

        $ticketMedio = $aceitos > 0 ? $valorAceitos / $aceitos : 0;

        return [
            'total' => $total,
            'aceitos' => $aceitos,
            'ticket_medio' => (float)$ticketMedio,
        ];
    }

    /**
     * Métricas Assinatura
     * Total (ativo), Valor, Ticket médio, Cancelamento
     */
    private function getAssinaturaMetrics($companyId, $startDate, $endDate)
    {
        // Total Ativo = Mestres (pai) não cancelados E que não têm filhos cancelados
        $totalAtivos = $this->applyCompanyFilter(Invoice::query(), $companyId)
            ->where('type', 'Assinatura')
            ->where('status', '!=', 'canceled')
            ->whereDate('date', '>=', $startDate)
            ->whereDate('date', '<=', $endDate)
            ->whereNull('parent_invoice_id')
            ->whereDoesntHave('childInvoices', function ($query) {
                $query->where('status', 'canceled');
            })
            ->count();

        // Valor = Soma de TODOS (mestres + filhas) que estão PAGOS no período
        $valor = $this->applyCompanyFilter(Invoice::query(), $companyId)
            ->where('type', 'Assinatura')
            ->where('status', 'paid')
            ->whereDate('date', '>=', $startDate)
            ->whereDate('date', '<=', $endDate)
            ->sum('total');

        // Ticket Médio = Soma de todos os pagos / Quantidade de todos os pagos (mestres + filhas)
        $countPagos = $this->applyCompanyFilter(Invoice::query(), $companyId)
            ->where('type', 'Assinatura')
            ->where('status', 'paid')
            ->whereDate('date', '>=', $startDate)
            ->whereDate('date', '<=', $endDate)
            ->count();

        $ticketMedio = $countPagos > 0 ? $valor / $countPagos : 0;

        // Cancelamento = Quantidade de faturas canceladas do tipo assinatura no período (mestres + filhas)
        $cancelamento = $this->applyCompanyFilter(Invoice::query(), $companyId)
            ->where('type', 'Assinatura')
            ->where('status', 'canceled')
            ->whereDate('date', '>=', $startDate)
            ->whereDate('date', '<=', $endDate)
            ->count();

        return [
            'total' => $totalAtivos,
            'valor' => (float)$valor,
            'ticket_medio' => (float)$ticketMedio,
            'cancelamento' => $cancelamento,
        ];
    }

    /**
     * Gráfico: Receita, Despesa e Lucro do mês
     * Mostra dias do 1 até o último dia do mês somente
     */
    private function getGraficoMensalAtual($companyId, $startDate, $endDate)
    {
        // Determinar granularidade baseado no período
        $periodDays = $startDate->diffInDays($endDate);
        
        // Se período > 90 dias, mostrar por MÊS. Senão, por DIA
        if ($periodDays > 90) {
            return $this->getGraficoMensal($companyId, $startDate, $endDate);
        } else {
            return $this->getGraficoDiario($companyId, $startDate, $endDate);
        }
    }

    /**
     * Gráfico diário: para períodos curtos (< 90 dias)
     */
    private function getGraficoDiario($companyId, $startDate, $endDate)
    {
        // Determinar intervalo: primeiro dia do mês inicial até último dia do mês final
        $primeiroDialMes = $startDate->copy()->startOfMonth();
        $ultimoDiaMes = $endDate->copy()->endOfMonth();
        
        $dias = [];
        $current = $primeiroDialMes->copy();

        while ($current <= $ultimoDiaMes) {
            $dayKey = $current->format('Y-m-d');

            // Verificar se está dentro do período selecionado
            $dentroDoPeríodo = $current >= $startDate && $current <= $endDate;

            if ($dentroDoPeríodo) {
                // Receita do dia (faturas pagas)
                $receita = $this->applyCompanyFilter(Invoice::query(), $companyId)
                    ->where('status', 'paid')
                    ->whereDate('date', $dayKey)
                    ->sum('total');

                // Despesa do dia (despesas pagas)
                $despesa = $this->applyCompanyFilter(Expense::query(), $companyId)
                    ->where('status', 'paid')
                    ->whereDate('created_at', $dayKey)
                    ->sum('value');

                $lucro = $receita - $despesa;
            } else {
                // Fora do período, valores zerados (não mostra no gráfico)
                $receita = 0;
                $despesa = 0;
                $lucro = 0;
            }

            $dias[] = [
                'dia' => (int)$current->format('d'),
                'data' => $dayKey,
                'receita' => (float)$receita,
                'despesa' => (float)$despesa,
                'lucro' => (float)$lucro,
            ];

            $current->addDay();
        }

        return $dias;
    }

    /**
     * Gráfico mensal: para períodos longos (> 90 dias)
     */
    private function getGraficoMensal($companyId, $startDate, $endDate)
    {
        $meses = [];
        $current = $startDate->copy()->startOfMonth();
        
        // Meses em português
        $monthNames = [
            1 => 'Jan', 2 => 'Fev', 3 => 'Mar', 4 => 'Abr',
            5 => 'Mai', 6 => 'Jun', 7 => 'Jul', 8 => 'Ago',
            9 => 'Set', 10 => 'Out', 11 => 'Nov', 12 => 'Dez'
        ];

        while ($current <= $endDate) {
            $mes = $current->format('Y-m');
            $primeiroDialMes = $current->copy()->startOfMonth();
            $ultimoDiaMes = $current->copy()->endOfMonth();

            // Receita do mês (dentro do período selecionado)
            $receita = $this->applyCompanyFilter(Invoice::query(), $companyId)
                ->where('status', 'paid')
                ->whereBetween(DB::raw('DATE(date)'), [$primeiroDialMes->format('Y-m-d'), $ultimoDiaMes->format('Y-m-d')])
                ->sum('total');

            // Despesa do mês (dentro do período selecionado)
            $despesa = $this->applyCompanyFilter(Expense::query(), $companyId)
                ->where('status', 'paid')
                ->whereBetween(DB::raw('DATE(created_at)'), [$primeiroDialMes->format('Y-m-d'), $ultimoDiaMes->format('Y-m-d')])
                ->sum('value');

            $lucro = $receita - $despesa;

            $meses[] = [
                'dia' => $monthNames[$current->month],
                'data' => $mes,
                'receita' => (float)$receita,
                'despesa' => (float)$despesa,
                'lucro' => (float)$lucro,
            ];

            $current->addMonth();
        }

        return $meses;
    }
}

