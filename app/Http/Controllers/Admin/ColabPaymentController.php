<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ColabPayment;
use App\Models\User;
use App\Models\Expense;
use App\Models\ExpenseColabPayment;
use App\Models\ExpenseCategory;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class ColabPaymentController extends Controller
{
    private function addBusinessDays(Carbon $date, int $days): Carbon
    {
        $d = $date->copy();
        $added = 0;
        while ($added < $days) {
            $d->addDay();
            // ISO: 1=Mon ... 6=Sat, 7=Sun
            if (!in_array($d->dayOfWeekIso, [6, 7])) {
                $added++;
            }
        }
        return $d;
    }
    /**
     * Display collaborator earnings page
     */
    public function index(int $userId)
    {
        $user = User::whereIn('role', array_merge(['admin'], User::COLLABORATOR_ROLES))->findOrFail($userId);

        $query = ColabPayment::with(['task'])->where('user_id', $userId);

        // Filters
        $status = request('status');
        $q = request('q');
        $dateStart = request('dateStart');
        $dateEnd = request('dateEnd');

        // Default period: 1 month before current day to 1 month after current day
        if (empty($dateStart) && empty($dateEnd)) {
            $dateStart = Carbon::now()->subMonth()->toDateString(); // 1 month ago from today
            $dateEnd = Carbon::now()->addMonth()->toDateString();   // 1 month forward from today
        }

        if (!empty($status)) {
            $query->where('status', $status);
        }

        // Search by ID (exact)
        if (!empty($q)) {
            if (is_numeric($q)) {
                $query->where('id', (int) $q);
            }
        }

        // Date range (created_at)
        if (!empty($dateStart) || !empty($dateEnd)) {
            $start = $dateStart ? Carbon::parse($dateStart)->startOfDay() : null;
            $end = $dateEnd ? Carbon::parse($dateEnd)->endOfDay() : null;
            $query->when($start, fn($qb) => $qb->where('created_at', '>=', $start))
                ->when($end, fn($qb) => $qb->where('created_at', '<=', $end));
        }

        // Analytics (sempre com todos os dados, sem filtro)
        $total = ColabPayment::where('user_id', $userId)->count();
        $pending = ColabPayment::where('user_id', $userId)->where('status', 'pending')->count();
        $requested = ColabPayment::where('user_id', $userId)->where('status', 'requested')->count();
        $received = ColabPayment::where('user_id', $userId)->where('status', 'received')->count();
        $cancelled = ColabPayment::where('user_id', $userId)->where('status', 'cancelled')->count();

        $totalValue = ColabPayment::where('user_id', $userId)->sum('value');
        $pendingValue = ColabPayment::where('user_id', $userId)->where('status', 'pending')->sum('value');
        $requestedValue = ColabPayment::where('user_id', $userId)->where('status', 'requested')->sum('value');
        $receivedValue = ColabPayment::where('user_id', $userId)->where('status', 'received')->sum('value');

        // Get companies for the request modal (qualify columns to avoid ambiguous 'id')
        $companies = $user->companies()
            ->select('companies.id as id', 'companies.name as name')
            ->get();

        // Pagination (support both perPage and per_page)
        $perPage = (int) (request('perPage', request('per_page', 10)));
        $payments = $query->orderBy('created_at', 'desc')->paginate($perPage);

        return Inertia::render('admin/collaborators/earnings', [
            'user' => $user,
            'paymentsData' => $payments->items(),
            'paymentsMeta' => [
                'current_page' => $payments->currentPage(),
                'last_page' => $payments->lastPage(),
                'per_page' => $payments->perPage(),
                'total' => $payments->total(),
                'from' => $payments->firstItem(),
                'to' => $payments->lastItem(),
            ],
            'analytics' => [
                'total' => $total,
                'pending' => $pending,
                'requested' => $requested,
                'received' => $received,
                'cancelled' => $cancelled,
                'totalValue' => (float) $totalValue,
                'pendingValue' => (float) $pendingValue,
                'requestedValue' => (float) $requestedValue,
                'receivedValue' => (float) $receivedValue,
            ],
            'filters' => [
                'q' => $q,
                'status' => $status,
                'dateStart' => $dateStart,
                'dateEnd' => $dateEnd,
                'perPage' => $perPage,
            ],
            'companies' => $companies,
        ]);
    }

    /**
     * Store a new colab payment
     */
    public function store(Request $request, int $userId)
    {
        $user = User::whereIn('role', array_merge(['admin'], User::COLLABORATOR_ROLES))->findOrFail($userId);

        $validated = $request->validate([
            'task_id' => 'nullable|exists:tasks,id',
            'value' => 'required|numeric|min:0.01',
            'description' => 'nullable|string|max:500',
        ]);

        $payment = ColabPayment::create([
            'user_id' => $userId,
            'task_id' => $validated['task_id'] ?? null,
            'value' => $validated['value'],
            'status' => 'pending',
        ]);

        return redirect()->route('admin.collaborators.earnings', $userId)
            ->with('success', 'Ganho adicionado com sucesso!');
    }

    public function update(Request $request, int $userId, int $paymentId)
    {
        $user = User::whereIn('role', array_merge(['admin'], User::COLLABORATOR_ROLES))->findOrFail($userId);
        $payment = ColabPayment::where('user_id', $userId)->findOrFail($paymentId);

        $validated = $request->validate([
            'task_id' => 'nullable|exists:tasks,id',
            'value' => 'required|numeric|min:0.01',
            'status' => 'required|in:pending,requested,received,cancelled',
        ]);

        // 1. CORREÇÃO DE TIPAGEM: Resolve o 500 de cast decimal (se o Model tiver decimal:2)
        $validated['value'] = (float) $validated['value'];

        $newStatus = $validated['status'];
        $previousExpenseId = $payment->expense_id;

        // Tenta atualizar o ColabPayment (Esta linha deve funcionar após a correção do float)
        $payment->update($validated);


        // --- LÓGICA 1: GERAR DESPESA AO SOLICITAR ('requested') ---

        if ($newStatus === 'requested' && !$payment->expense_id) {

            try {
                // Busca/Cria Categoria
                $category = ExpenseCategory::firstOrCreate(
                    ['name' => 'Colaborador'],
                    ['description' => 'Despesas geradas por solicitação de ganhos de colaborador']
                );

                // Dados calculados
                $dueDate = $this->addBusinessDays(now(), 2);
                $categoryId = $category->id;

                // Obtém o ID da Companhia (garantido pelo seu teste SQL)
                $companyId = $user->companies()->first()->id ?? null;

                $collaboratorName = trim($user->first_name . ' ' . $user->last_name) ?: ('Colaborador #' . $userId);

                // 2. CRIAÇÃO DA DESPESA

                $expense = Expense::create([
                    'user_id' => $userId,
                    'company_id' => $companyId,

                    // ➡️ CORREÇÃO: Usar 'category_id' em vez de 'expense_category_id'
                    'category_id' => $categoryId,
                    // ➡️ CORREÇÃO 1: Nome da despesa com o nome do colaborador
                    'name' => 'Pagamento de Ganho: ' . $collaboratorName,
                    // Removendo 'title', pois 'name' é o título principal
                    'value' => $payment->value,
                    // ➡️ CORREÇÃO 2: Status em inglês (pendente)
                    'status' => \App\Enums\StatusEnum::EXPENSE_PENDING,
                    'payment_limit_date' => $dueDate->toDateString(),
                    'type' => 'variável',
                    'billable' => true,
                    'comment' => 'Solicitação de pagamento do colaborador ' . $collaboratorName,
                ]);

                // 3. VINCULA O GANHO À NOVA DESPESA
                $payment->update(['expense_id' => $expense->id]);

                // 4. Retorno de Sucesso (Ganho Atualizado + Despesa Criada)
                return response()->json([
                    'success' => true,
                    'message' => 'Ganho atualizado e Despesa de Pagamento criada!',
                    'expense_id' => $expense->id,
                ]);
            } catch (\Throwable $e) {
                // O 500 está sendo capturado aqui, se o Expense::create falhar.
                Log::error("Erro ao criar Expense para ColabPayment #{$paymentId}: " . $e->getMessage());

                // Retorna um erro detalhado (para ambiente de desenvolvimento)
                return response()->json([
                    'success' => false,
                    'message' => 'Erro interno na criação da despesa. Verifique os logs do servidor.',
                    // 'error_details' => $e->getMessage(), // Descomente em DEV se precisar do erro exato
                ], 500);
            }
        }

        // --- LÓGICA 2: CANCELAMENTO ('cancelled') ---

        if ($newStatus === 'cancelled' && $previousExpenseId) {

            // Remove o link intermediário
            ExpenseColabPayment::where('colab_payment_id', $payment->id)->delete();

            $payment->update(['expense_id' => null]);

            // Recalcula o total da despesa principal
            $newTotal = ColabPayment::where('expense_id', $previousExpenseId)->sum('value');

            if ($newTotal <= 0) {
                // Se não houver mais ganhos vinculados, delete a despesa
                Expense::where('id', $previousExpenseId)->delete();
            } else {
                // Atualiza o valor da despesa
                Expense::where('id', $previousExpenseId)->update(['value' => $newTotal]);
            }
        }

        // 5. Retorno final se apenas o status foi atualizado (e não foi 'requested' ou 'cancelled')
        return response()->json([
            'success' => true,
            'message' => 'Ganho atualizado com sucesso!',
        ]);
    }

    /**
     * Delete colab payment
     */
    public function destroy(int $userId, int $paymentId)
    {
        $user = User::whereIn('role', array_merge(['admin'], User::COLLABORATOR_ROLES))->findOrFail($userId);
        $payment = ColabPayment::where('user_id', $userId)->findOrFail($paymentId);

        // Não pode deletar se já foi solicitado ou recebido
        if (in_array($payment->status, ['requested', 'received'])) {
            return response()->json([
                'success' => false,
                'message' => 'Não é possível deletar um ganho já solicitado ou recebido.',
            ], 400);
        }
        $expId = $payment->expense_id;

        if ($expId) {
            ExpenseColabPayment::where('colab_payment_id', $payment->id)->delete();
            $payment->expense_id = null;
        }

        $payment->delete();

        if ($expId) {
            $newTotal = ColabPayment::where('expense_id', $expId)->sum('value');
            Expense::where('id', $expId)->update(['value' => $newTotal]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Ganho removido com sucesso!',
        ]);
    }

    /**
     * Request payment for selected colab payments
     */
    public function requestPayment(Request $request, int $userId)
    {
        $user = User::whereIn('role', array_merge(['admin'], User::COLLABORATOR_ROLES))->findOrFail($userId);

        $validated = $request->validate([
            'payment_ids' => 'required|array|min:1',
            'payment_ids.*' => 'required|exists:colab_payments,id',
            'company_id' => 'nullable|exists:companies,id',
        ]);

        DB::beginTransaction();

        try {
            // Busca os pagamentos selecionados
            $payments = ColabPayment::whereIn('id', $validated['payment_ids'])
                ->where('user_id', $userId)
                ->where('status', 'pending')
                ->get();

            if ($payments->isEmpty()) {
                throw new \Exception('Nenhum ganho pendente encontrado.');
            }

            // Calcula o valor total
            $totalValue = $payments->sum('value');

            // Categoria "Colaborador"
            $category = ExpenseCategory::firstOrCreate(
                ['name' => 'Colaborador'],
                ['description' => 'Pagamentos para colaboradores']
            );

            // Data de vencimento: +2 dias úteis
            $dueDate = $this->addBusinessDays(now(), 2);

            // Cria a despesa obedecendo aos requisitos informados
            // Cria a despesa obedecendo aos requisitos informados
            $expense = Expense::create([
                // ➡️ 1. CORREÇÃO DE NOME: Usar o nome completo do colaborador (mais profissional)
                'name' => 'Pagamento de Ganhos: ' . trim(($user->first_name . ' ' . $user->last_name)),
                'type' => 'variável',
                'company_id' => $validated['company_id'] ?? null,
                'user_id' => $userId,
                'value' => $totalValue,

                // ➡️ 2. CORREÇÃO DE STATUS: O status da despesa deve ser 'pending' ou 'requested' (em inglês)
                // Se o ganho foi solicitado, a despesa também deve ser solicitada/pendente
                // Usando 'requested' se o Enums já estiver atualizado e aceitar
                'status' => \App\Enums\StatusEnum::EXPENSE_PENDING, // Usar 'requested' (Solicitada)

                'payment_limit_date' => $dueDate->toDateString(),
                'comment' => 'Solicitação de ganhos do colaborador ' . trim($user->first_name . ' ' . $user->last_name),
                'category_id' => $category->id,
                'billable' => true,
                'code' => $user->pix,
            ]);

            // Vincula os pagamentos à despesa
            foreach ($payments as $payment) {
                ExpenseColabPayment::create([
                    'expense_id' => $expense->id,
                    'colab_payment_id' => $payment->id,
                ]);

                // Atualiza status para "solicitado"
                $payment->update([
                    'status' => 'requested',
                    'expense_id' => $expense->id,
                ]);
            }

            DB::commit();

            // Para requisições Inertia, retorne um redirect com flash (evita erro de JSON)
            if (!$request->wantsJson()) {
                return redirect()
                    ->route('admin.collaborators.earnings', $userId)
                    ->with('success', 'Solicitação de ganhos criada com sucesso!')
                    ->with('expense_id', $expense->id);
            }

            // API JSON fallback
            return response()->json([
                'success' => true,
                'message' => 'Solicitação de ganhos criada com sucesso!',
                'expense_id' => $expense->id,
            ]);
        } catch (\Exception $e) {
            DB::rollBack();

            // Para Inertia, redirecione com erro
            if (!$request->wantsJson()) {
                return redirect()
                    ->route('admin.collaborators.earnings', $userId)
                    ->withErrors(['message' => 'Erro ao criar solicitação: ' . $e->getMessage()]);
            }

            // API JSON fallback
            return response()->json([
                'success' => false,
                'message' => 'Erro ao criar solicitação: ' . $e->getMessage(),
            ], 400);
        }
    }
}
