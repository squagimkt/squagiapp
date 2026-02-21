<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Models\Estimate;
use App\Enums\StatusEnum;
use Illuminate\Support\Facades\Log; // ✅ Corrigido
use Illuminate\Support\Facades\DB;  // ✅ Adicionado
use App\Models\Lead;
use App\Models\Company;

class EstimateController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'q' => 'nullable|string|max:255',
            'status' => 'nullable|string|max:50',
            'type' => 'nullable|string|max:50',
            'client_type' => 'nullable|string|in:lead,company',
            'dateStart' => 'nullable|date',
            'dateEnd' => 'nullable|date',
            'perPage' => 'nullable|integer'
        ]);

        // Define data padrão baseada em São Paulo (3 meses: anterior, atual e próximo)
        $today = now('America/Sao_Paulo');
        $defaultStart = $today->copy()->subMonth()->startOfMonth()->format('Y-m-d'); // Primeiro dia do mês anterior
        $defaultEnd = $today->copy()->addMonth()->endOfMonth()->format('Y-m-d');     // Último dia do próximo mês

        $dateStart = $request->input('dateStart', $defaultStart);
        $dateEnd = $request->input('dateEnd', $defaultEnd);

        // Normaliza datas caso venham em formato brasileiro (dd/mm/YYYY)
        if ($dateStart && str_contains($dateStart, '/')) {
            try {
                $dateStart = \Carbon\Carbon::createFromFormat('d/m/Y', $dateStart)->format('Y-m-d');
            } catch (\Throwable $e) {
            }
        }
        if ($dateEnd && str_contains($dateEnd, '/')) {
            try {
                $dateEnd = \Carbon\Carbon::createFromFormat('d/m/Y', $dateEnd)->format('Y-m-d');
            } catch (\Throwable $e) {
            }
        }

        $filters = [
            'q' => $request->input('q'),
            'status' => $request->input('status'),
            'type' => $request->input('type'),
            'client_type' => $request->input('client_type'),
            'dateStart' => $dateStart,
            'dateEnd' => $dateEnd,
            'perPage' => (int) $request->input('perPage', 25),
        ];

        // --- 1. CONSULTA PRINCIPAL (PAGINAÇÃO) ---
        $query = Estimate::with(['items', 'company', 'lead'])->select(['id', 'hash', 'status', 'type', 'total', 'client_note', 'company_id', 'lead_id', 'created_at', 'date', 'duedate']);

        if ($filters['q']) {
            $q = $filters['q'];
            $query->where(function ($sub) use ($q) {
                $sub->where('hash', 'like', "%{$q}%")
                    ->orWhere('id', $q)
                    ->orWhere('client_note', 'like', "%{$q}%");
            });
        }

        if ($filters['status']) {
            if ($filters['status'] === 'pendente' || $filters['status'] === 'pending') {
                $query->where('status', StatusEnum::ESTIMATE_PENDING);
            } else {
                $query->where('status', $filters['status']);
            }
        }

        if ($filters['type']) {
            $query->where('type', $filters['type']);
        }

        // Filtro de tipo de cliente (lead ou empresa)
        if ($filters['client_type']) {
            if ($filters['client_type'] === 'lead') {
                // Apenas orçamentos com lead e SEM empresa
                $query->whereNotNull('lead_id')->whereNull('company_id');
            } elseif ($filters['client_type'] === 'company') {
                // Qualquer orçamento com empresa, independente de ter lead também
                $query->whereNotNull('company_id');
            }
        }

        // APLICAÇÃO DO FILTRO DE DATA (APENAS CRIADO_EM)
        if ($filters['dateStart'] && trim($filters['dateStart']) !== '') {
            $query->whereDate('created_at', '>=', $filters['dateStart']); // CORRETO
        }

        if ($filters['dateEnd'] && trim($filters['dateEnd']) !== '') {
            $query->whereDate('created_at', '<=', $filters['dateEnd']); // CORRETO
        }

        $estimates = $query->orderBy('created_at', 'desc');

        // Se perPage é 0, retorna todos os registros sem paginação
        if ($filters['perPage'] <= 0) {
            $estimatesData = $estimates->get();
            $estimatesPayload = [
                'data' => $estimatesData->toArray(),
                'meta' => [
                    'current_page' => 1,
                    'last_page' => 1,
                    'per_page' => $estimatesData->count(),
                    'total' => $estimatesData->count(),
                    'from' => 1,
                    'to' => $estimatesData->count(),
                ],
            ];
        } else {
            $estimates = $estimates->paginate($filters['perPage'])->withQueryString();

            // --- 2. PREVENÇÃO DE PÁGINA INVÁLIDA (MANTIDO) ---
            $requestedPage = (int) $request->query('page', 1);
            $lastPage = max(1, $estimates->lastPage());

            if ($requestedPage > $lastPage && $lastPage > 0) {
                $qs = $request->query();
                $qs['page'] = $lastPage;
                return redirect()->route('admin.estimates.index', $qs);
            }

            // --- 3. PREPAR ÁÇÃ O DA RESPOSTA INERTIA ---
            $estimatesPayload = [];
            if (is_object($estimates) && method_exists($estimates, 'items')) {
                $estimatesPayload['data'] = $estimates->items();
                $estimatesPayload['meta'] = [
                    'current_page' => $estimates->currentPage(),
                    'last_page' => $estimates->lastPage(),
                    'per_page' => $estimates->perPage(),
                    'total' => $estimates->total(),
                    'from' => $estimates->firstItem(),
                    'to' => $estimates->lastItem(),
                ];
            } else {
                $estimatesPayload = ['data' => [], 'meta' => [
                    'current_page' => 1,
                    'last_page' => 1,
                    'per_page' => $filters['perPage'],
                    'total' => 0,
                    'from' => 0,
                    'to' => 0,
                ]];
            }
        }

        // --- 4. CÁLCULO DE ESTATÍSTICAS ---
        $statisticsQuery = Estimate::query();

        // REAPLICAÇÃO DOS FILTROS (q, type, status) NA CONSULTA DE ESTATÍSTICAS
        if ($filters['q']) {
            $q = $filters['q'];
            $statisticsQuery->where(function ($sub) use ($q) {
                $sub->where('hash', 'like', "%{$q}%")
                    ->orWhere('id', $q)
                    ->orWhere('client_note', 'like', "%{$q}%");
            });
        }

        if ($filters['status']) {
            if ($filters['status'] === 'pendente' || $filters['status'] === 'pending') {
                $statisticsQuery->where('status', StatusEnum::ESTIMATE_PENDING);
            } else {
                $statisticsQuery->where('status', $filters['status']);
            }
        }

        if ($filters['type']) {
            $statisticsQuery->where('type', $filters['type']);
        }

        // Filtro de tipo de cliente (lead ou empresa)
        if ($filters['client_type']) {
            if ($filters['client_type'] === 'lead') {
                // Apenas orçamentos com lead e SEM empresa
                $statisticsQuery->whereNotNull('lead_id')->whereNull('company_id');
            } elseif ($filters['client_type'] === 'company') {
                // Qualquer orçamento com empresa, independente de ter lead também
                $statisticsQuery->whereNotNull('company_id');
            }
        }

        // FILTRO DE DATA NA ESTATÍSTICA (APENAS CRIADO_EM)
        if ($filters['dateStart'] && trim($filters['dateStart']) !== '') {
            $statisticsQuery->whereDate('created_at', '>=', $filters['dateStart']); // CORRETO
        }
        if ($filters['dateEnd'] && trim($filters['dateEnd']) !== '') {
            $statisticsQuery->whereDate('created_at', '<=', $filters['dateEnd']); // CORRETO
        }

        // ... (Cálculo das estatísticas)

        $statistics = [
            'total' => $statisticsQuery->count(),
            'pending' => (clone $statisticsQuery)->where('status', StatusEnum::ESTIMATE_PENDING)->count(),
            'accepted' => (clone $statisticsQuery)->where('status', StatusEnum::ESTIMATE_ACCEPTED)->count(),
            'rejected' => (clone $statisticsQuery)->where('status', StatusEnum::ESTIMATE_REJECTED)->count(),
            'expired' => (clone $statisticsQuery)->where('status', StatusEnum::ESTIMATE_EXPIRED)->count(),
            'total_value' => $statisticsQuery->sum('total'),
            'pending_value' => (clone $statisticsQuery)->where('status', StatusEnum::ESTIMATE_PENDING)->sum('total'),
            'accepted_value' => (clone $statisticsQuery)->where('status', StatusEnum::ESTIMATE_ACCEPTED)->sum('total')
        ];

        // --- 4. PREPARAÇÃO DA RESPOSTA INERTIA ---
        $estimatesPayload = [];
        if (is_object($estimates) && method_exists($estimates, 'items')) {
            $estimatesPayload['data'] = $estimates->items();
            $estimatesPayload['meta'] = [
                'current_page' => $estimates->currentPage(),
                'last_page' => $estimates->lastPage(),
                'per_page' => $estimates->perPage(),
                'total' => $estimates->total(),
                'from' => $estimates->firstItem(),
                'to' => $estimates->lastItem(),
            ];
        } else {
            $estimatesPayload = ['data' => [], 'meta' => [
                'current_page' => 1,
                'last_page' => 1,
                'per_page' => $filters['perPage'],
                'total' => 0,
                'from' => 0,
                'to' => 0,
            ]];
        }

        return Inertia::render('admin/estimates/Index', [
            'estimates' => $estimatesPayload,
            'statistics' => $statistics,
            'filters' => $filters,
        ]);
    }

    public function create(Request $request)
    {
        $leadId = $request->query('lead_id');
        
        return Inertia::render('admin/estimates/Create', [
            'initialLeadId' => $leadId ? (int)$leadId : null,
        ]);
    }

    public function store(Request $request)
    {
        // 🌟 NOVO CÓDIGO AQUI: Inicia a Transação
        DB::beginTransaction();

        try {
            Log::info('EstimateController@store - Request received', [
                'has_items' => $request->has('items'),
                'items_count' => is_array($request->input('items')) ? count($request->input('items')) : 0,
            ]);

            $data = $request->validate([
                'type' => 'nullable|string',
                'company_id' => 'nullable|exists:companies,id',
                'lead_id' => 'nullable|exists:leads,id',
                'user_company_id' => 'nullable|integer',
                'date' => 'nullable|date',
                'duedate' => 'nullable|date',
                'status' => 'nullable|string|in:pendente,accepted,rejected,expired,pending',
                'is_recurring' => 'nullable|boolean',
                'recurrence_period' => 'nullable|string',
                'infinite_recurrence' => 'nullable|boolean',
                'total_cycles' => 'nullable|integer',
                'discount_type' => 'nullable|string',
                'discount_value' => 'nullable|numeric',
                'coupon_id' => 'nullable|exists:coupons,id',
                'agent_id' => 'nullable|exists:users,id',
                'subtotal' => 'nullable|numeric',
                'total_tax' => 'nullable|numeric',
                'discount' => 'nullable|numeric',
                'total' => 'nullable|numeric',
                'client_note' => 'nullable|string',
                'admin_note' => 'nullable|string',
                'send_webhook' => 'nullable|boolean',
                'items' => 'nullable|array',
                'items.*.name' => 'required_with:items|string',
                'items.*.unit' => 'nullable|numeric',
                'items.*.value' => 'nullable',
                'items.*.tax_id' => 'nullable|array',
                'items.*.taxes' => 'nullable|array',
            ]);

            // 1. Validação: Precisa ter Empresa OU Lead
            if (empty($data['company_id']) && empty($data['lead_id'])) {
                // 🌟 NOVO CÓDIGO AQUI: Antes de retornar, faz o rollback
                DB::rollBack();
                return response()->json(['success' => false, 'error' => 'Informe a empresa ou selecione um lead'], 422);
            }

            // 2. Determinar user_company_id com lógica correta
            if (empty($data['user_company_id'])) {
                // Prioridade 1: Se tem company_id, usa ele
                if (!empty($data['company_id'])) {
                    $data['user_company_id'] = $data['company_id'];
                } 
                // Prioridade 2: Se tem lead_id, busca a company do lead
                elseif (!empty($data['lead_id'])) {
                    $lead = Lead::find($data['lead_id']);
                    if ($lead && $lead->company_id) {
                        $data['user_company_id'] = $lead->company_id;
                    } else {
                        // Prioridade 3: company do usuário logado
                        $user = auth()->user();
                        $data['user_company_id'] = $user->company_id ?? $user->user_company_id ?? 1;
                    }
                } 
                // Prioridade 3: company do usuário logado
                else {
                    $user = auth()->user();
                    $data['user_company_id'] = $user->company_id ?? $user->user_company_id ?? 1;
                }
            }

            // 3. CORREÇÃO DO ERRO ATUAL: total_cycles não pode ser null
            // Se for nulo (infinito), forçamos 0 para o banco aceitar
            if (!isset($data['total_cycles']) || $data['total_cycles'] === null) {
                $data['total_cycles'] = 0;
            }

            // Mapeia agent_id para user_id
            if (isset($data['agent_id'])) {
                $data['user_id'] = $data['agent_id'];
                unset($data['agent_id']);
            }

            // Define valores padrão para campos numéricos
            $data['discount_value'] = $data['discount_value'] ?? 0;
            $data['subtotal'] = $data['subtotal'] ?? 0;
            $data['total_tax'] = $data['total_tax'] ?? 0;
            $data['total'] = $data['total'] ?? 0;

            // Mapear status: 'pending' ou 'pendente' para StatusEnum::ESTIMATE_PENDING
            if (!isset($data['status']) || $data['status'] === null || $data['status'] === 'pending' || $data['status'] === 'pendente') {
                $data['status'] = \App\Enums\StatusEnum::ESTIMATE_PENDING;
            }

            // Extrai items para processar depois
            $itemsData = $data['items'] ?? [];
            unset($data['items']);

            $data['hash'] = bin2hex(random_bytes(12));

            // Desabilita eventos para evitar webhook disparar antes dos items serem criados
            \App\Models\Estimate::withoutEvents(function () use (&$estimate, $data) {
                $estimate = \App\Models\Estimate::create($data);
            });

            // Processa os Itens
            if (!empty($itemsData) && is_array($itemsData)) {
                $subtotal = 0;
                $totalTax = 0;

                foreach ($itemsData as $index => $itemData) {
                    // Normaliza valor (seu código)
                    if (isset($itemData['value']) && is_string($itemData['value'])) {
                        $value = $itemData['value'];
                        if (strpos($value, '.') !== false && strpos($value, ',') !== false) {
                            $value = str_replace('.', '', $value);
                            $value = str_replace(',', '.', $value);
                        } else if (strpos($value, ',') !== false) {
                            $value = str_replace(',', '.', $value);
                        }
                        $itemData['value'] = floatval($value);
                    }

                    $unit = isset($itemData['unit']) ? (float)$itemData['unit'] : (isset($itemData['qty']) ? (float)$itemData['qty'] : 1.0);
                    $unitValue = isset($itemData['value']) ? (float)$itemData['value'] : 0.0;

                    $taxIds = [];
                    // ... (Seu código de processamento de impostos) ...
                    if (!empty($itemData['tax_id'])) {
                        if (is_array($itemData['tax_id'])) $taxIds = array_merge($taxIds, $itemData['tax_id']);
                        else $taxIds[] = $itemData['tax_id'];
                    }
                    if (!empty($itemData['tax2_id'])) $taxIds[] = $itemData['tax2_id'];
                    if (!empty($itemData['tax'])) $taxIds[] = $itemData['tax'];
                    if (!empty($itemData['tax2'])) $taxIds[] = $itemData['tax2'];
                    if (!empty($itemData['taxes']) && is_array($itemData['taxes'])) $taxIds = array_merge($taxIds, $itemData['taxes']);

                    $taxIds = array_filter(array_unique($taxIds));
                    $taxIds = empty($taxIds) ? null : array_values($taxIds);

                    $itemPayload = [
                        'estimate_id' => $estimate->id,
                        'name' => $itemData['name'] ?? '',
                        'description' => $itemData['description'] ?? '',
                        'unit' => $unit,
                        'value' => $unitValue,
                        'tax_id' => $taxIds ? $taxIds[0] : null,
                        'tax2_id' => count($taxIds ?? []) > 1 ? $taxIds[1] : null,
                        'item_order' => $index + 1,
                    ];

                    \App\Models\EstimateItem::create($itemPayload);

                    $line = $unit * $unitValue;
                    $subtotal += $line;

                    if ($taxIds) {
                        $taxes = \App\Models\Taxa::whereIn('id', $taxIds)->get();
                        foreach ($taxes as $tax) {
                            if ($tax->type === 'percent') {
                                $totalTax += $line * ($tax->value / 100);
                            } elseif ($tax->type === 'fixed') {
                                $totalTax += $tax->value;
                            }
                        }
                    }
                }

                $estimate->subtotal = round($subtotal, 2);
                $estimate->total_tax = round($totalTax, 2);
                $estimate->total = round(max(0, $subtotal + $totalTax - ($data['discount'] ?? 0)), 2);
                $estimate->save();
                
                // Manually log the activity since we used withoutEvents
                $this->logEstimateActivity($estimate, 'created');
            }

            // 🌟 NOVO CÓDIGO AQUI: Confirma a Transação!
            DB::commit();

            // Webhooks para estimate.created foram desabilitados
            if ($request->isJson()) {
                return response()->json(['success' => true, 'id' => $estimate->id, 'redirect' => route('admin.estimates.index')], 201);
            }

            return redirect()->route('admin.estimates.index')->with('success', 'Orçamento criado.');
        } catch (\Throwable $e) {
            // 🌟 NOVO CÓDIGO AQUI: Desfaz a transação em caso de erro
            DB::rollBack();

            if ($e instanceof \Illuminate\Validation\ValidationException) {
                Log::warning('EstimateController@store validation failed', ['errors' => $e->errors()]);
                if ($request->isJson()) {
                    return response()->json(['success' => false, 'errors' => $e->errors()], 422);
                }
                return redirect()->back()->withErrors($e->errors())->withInput();
            }

            Log::error('EstimateController@store error', ['message' => $e->getMessage(), 'trace' => $e->getTraceAsString()]);

            if ($request->isJson()) {
                return response()->json(['success' => false, 'error' => $e->getMessage()], 500);
            }
            throw $e;
        }
    }

    public function edit(Estimate $estimate)
    {
        $estimate->load(['estimateItems', 'company', 'lead']);

        // Log what we're sending to Vue
        Log::info('EstimateController@edit - Sending to Vue', [
            'estimate_id' => $estimate->id,
            'estimateItems_count' => count($estimate->estimateItems),
            'estimateItems_data' => $estimate->estimateItems->toArray(),
            'estimate_as_array' => $estimate->toArray(),
        ]);

        return Inertia::render('admin/estimates/Edit', ['estimate' => $estimate]);
    }

    public function update(Request $request, Estimate $estimate)
    {
        try {
            Log::info('EstimateController@update - Request received', [
                'estimate_id' => $estimate->id,
                'has_items' => $request->has('items'),
                'items_count' => is_array($request->input('items')) ? count($request->input('items')) : 0,
            ]);

            $data = $request->validate([
                'type' => 'nullable|string',
                'company_id' => 'nullable|exists:companies,id',
                'lead_id' => 'nullable|exists:leads,id',
                'user_company_id' => 'nullable|exists:companies,id',
                'date' => 'nullable|date',
                'duedate' => 'nullable|date',
                'status' => 'nullable|string|in:pendente,accepted,rejected,expired,pending,aceito,recusado,expirado,cancelado',
                'is_recurring' => 'nullable|boolean',
                'recurrence_period' => 'nullable|string',
                'infinite_recurrence' => 'nullable|boolean',
                'total_cycles' => 'nullable|integer',
                'discount_type' => 'nullable|string',
                'discount_value' => 'nullable|numeric',
                'coupon_id' => 'nullable|exists:coupons,id',
                'agent_id' => 'nullable|exists:users,id',
                'subtotal' => 'nullable|numeric',
                'total_tax' => 'nullable|numeric',
                'discount' => 'nullable|numeric',
                'total' => 'nullable|numeric',
                'client_note' => 'nullable|string',
                'admin_note' => 'nullable|string',
                'items' => 'nullable|array',
                'items.*.name' => 'required_with:items|string',
                'items.*.unit' => 'nullable|numeric',
                'items.*.value' => 'nullable',
                'items.*.tax_id' => 'nullable|array',
                'items.*.tax' => 'nullable',
                'items.*.tax2' => 'nullable',
                'register_payment' => 'nullable|boolean',
            ]);

            // Validate that at least one of company_id or lead_id is provided
            if (empty($data['company_id']) && empty($data['lead_id'])) {
                return response()->json(['success' => false, 'error' => 'Informe a empresa ou selecione um lead'], 422);
            }

            // ✅ NOVO: Limpeza e normalização de campos de recorrência
            // Se recurrence_period é 'none' ou vazio, limpar tudo relacionado
            if (empty($data['recurrence_period']) || $data['recurrence_period'] === 'none') {
                $data['recurrence_period'] = 'none';
                $data['is_recurring'] = false;
                $data['infinite_recurrence'] = false;
                $data['total_cycles'] = 1; // Sempre deve ter um valor padrão
            } else {
                // Se tem recurrence_period definido, garantir que is_recurring é true
                $data['is_recurring'] = true;
                
                // Validar ciclos baseado no tipo
                $type = $data['type'] ?? $estimate->type;
                
                if ($type === 'Parcelamento') {
                    // Parcelamento nunca é infinito
                    $data['infinite_recurrence'] = false;
                    // Garantir pelo menos 2 ciclos
                    $data['total_cycles'] = max(2, (int)($data['total_cycles'] ?? 2));
                } elseif ($type === 'Assinatura') {
                    // Assinatura sempre é infinita
                    $data['infinite_recurrence'] = true;
                    // Usar valor padrão quando é infinito (campo não pode ser NULL)
                    $data['total_cycles'] = 1;
                } else {
                    // Outros tipos (Avulso, 50/50) não podem ter recorrência
                    $data['recurrence_period'] = 'none';
                    $data['is_recurring'] = false;
                    $data['infinite_recurrence'] = false;
                    $data['total_cycles'] = 1;
                }
            }

            // Map agent_id to user_id for database consistency
            if (isset($data['agent_id'])) {
                $data['user_id'] = $data['agent_id'];
                unset($data['agent_id']);
            }

            // Ensure numeric fields that cannot be null in DB are set to safe defaults
            if (!isset($data['discount_value']) || $data['discount_value'] === null) {
                $data['discount_value'] = 0;
            }
            if (!isset($data['subtotal']) || $data['subtotal'] === null) {
                $data['subtotal'] = 0;
            }
            if (!isset($data['total_tax']) || $data['total_tax'] === null) {
                $data['total_tax'] = 0;
            }
            if (!isset($data['total']) || $data['total'] === null) {
                $data['total'] = 0;
            }

            // Extract items before updating estimate
            $itemsData = $data['items'] ?? [];
            unset($data['items']);
            unset($data['register_payment']);

            // ✅ CORREÇÃO: Normalizar status para inglês (mesmo que em store())
            if (isset($data['status'])) {
                if ($data['status'] === 'pendente') {
                    $data['status'] = StatusEnum::ESTIMATE_PENDING;
                } elseif ($data['status'] === 'aceito') {
                    $data['status'] = StatusEnum::ESTIMATE_ACCEPTED;
                } elseif ($data['status'] === 'recusado') {
                    $data['status'] = StatusEnum::ESTIMATE_REJECTED;
                } elseif ($data['status'] === 'expirado') {
                    $data['status'] = StatusEnum::ESTIMATE_EXPIRED;
                } elseif ($data['status'] === 'cancelado') {
                    $data['status'] = StatusEnum::ESTIMATE_CANCELED;
                }
            }

            // Update estimate
            $estimate->update($data);

            // Update items if provided
            if (!empty($itemsData) && is_array($itemsData)) {
                Log::info('EstimateController@update - Updating items', [
                    'estimate_id' => $estimate->id,
                    'items_count' => count($itemsData),
                    'items' => $itemsData,
                ]);

                // Delete existing items
                $estimate->estimateItems()->delete();

                $subtotal = 0;
                $totalTax = 0;

                foreach ($itemsData as $index => $itemData) {
                    // Normalize value formatting from frontend
                    if (isset($itemData['value']) && is_string($itemData['value'])) {
                        $value = $itemData['value'];
                        if (strpos($value, '.') !== false && strpos($value, ',') !== false) {
                            $value = str_replace('.', '', $value);
                            $value = str_replace(',', '.', $value);
                        } else if (strpos($value, ',') !== false) {
                            $value = str_replace(',', '.', $value);
                        }
                        $itemData['value'] = floatval($value);
                    }

                    $unit = isset($itemData['unit']) ? (float)$itemData['unit'] : (isset($itemData['qty']) ? (float)$itemData['qty'] : 1.0);
                    $unitValue = isset($itemData['value']) ? (float)$itemData['value'] : 0.0;

                    // Process tax ids from several possible fields
                    $taxIds = [];
                    if (!empty($itemData['tax_id'])) {
                        if (is_array($itemData['tax_id'])) $taxIds = array_merge($taxIds, $itemData['tax_id']);
                        else $taxIds[] = $itemData['tax_id'];
                    }
                    if (!empty($itemData['tax2_id'])) $taxIds[] = $itemData['tax2_id'];
                    if (!empty($itemData['tax'])) $taxIds[] = $itemData['tax'];
                    if (!empty($itemData['tax2'])) $taxIds[] = $itemData['tax2'];
                    if (!empty($itemData['taxes']) && is_array($itemData['taxes'])) $taxIds = array_merge($taxIds, $itemData['taxes']);

                    $taxIds = array_filter(array_unique($taxIds));
                    $taxIds = empty($taxIds) ? null : array_values($taxIds);

                    // Create EstimateItem
                    $itemPayload = [
                        'estimate_id' => $estimate->id,
                        'name' => $itemData['name'] ?? '',
                        'description' => $itemData['description'] ?? '',
                        'unit' => $unit,
                        'value' => $unitValue,
                        'tax_id' => $taxIds ? $taxIds[0] : null,
                        'tax2_id' => count($taxIds ?? []) > 1 ? $taxIds[1] : null,
                        'item_order' => $index + 1,
                    ];

                    \App\Models\EstimateItem::create($itemPayload);
                    $line = $unit * $unitValue;
                    $subtotal += $line;

                    // Calculate taxes for the item
                    if ($taxIds) {
                        $taxes = \App\Models\Taxa::whereIn('id', $taxIds)->get();
                        foreach ($taxes as $tax) {
                            if ($tax->type === 'percent') {
                                $totalTax += $line * ($tax->value / 100);
                            } elseif ($tax->type === 'fixed') {
                                $totalTax += $tax->value;
                            }
                        }
                    }
                }

                // Update estimate totals
                $estimate->subtotal = round($subtotal, 2);
                $estimate->total_tax = round($totalTax, 2);
                $estimate->total = round(max(0, $subtotal + $totalTax - ($data['discount'] ?? 0)), 2);
                $estimate->save();
            }

            if ($request->isJson()) {
                return response()->json(['success' => true, 'id' => $estimate->id], 200);
            }

            return redirect()->route('admin.estimates.index')->with('success', 'Orçamento atualizado.');
        } catch (\Throwable $e) {
            Log::error('EstimateController@update error', ['message' => $e->getMessage(), 'trace' => $e->getTraceAsString(), 'payload' => $request->all()]);
            if ($request->isJson()) {
                return response()->json(['success' => false, 'error' => $e->getMessage()], 500);
            }
            throw $e;
        }
    }

    public function destroy(Estimate $estimate)
    {
        // Prevent deletion if estimate has an associated invoice
        if ($estimate->invoice_id) {
            return redirect()->route('admin.estimates.show', $estimate)->with('error', 'Não é possível remover um orçamento que possui uma fatura vinculada. Remova a fatura primeiro.');
        }

        // Delete all estimate items first
        $estimate->estimateItems()->delete();
        $estimate->items()->delete();

        $estimate->delete();
        return redirect()->route('admin.estimates.index')->with('success', 'Orçamento removido com sucesso.');
    }

    public function accept(Request $request, Estimate $estimate)
    {
        $estimate->status = \App\Enums\StatusEnum::ESTIMATE_ACCEPTED;
        $estimate->save();
        return redirect()->route('admin.estimates.show', $estimate->id)->with('success', 'Orçamento aceito');
    }

    public function acceptForm(Request $request, Estimate $estimate)
    {
        // Renderiza o formulário com dados do orçamento e lead
        $lead = $estimate->lead;
        
        return Inertia::render('admin/estimates/AcceptForm', [
            'estimate' => $estimate,
            'lead' => $lead
        ]);
    }

    public function acceptWithData(Request $request, Estimate $estimate)
    {
        // Valida os dados
        $validated = $request->validate([
            'name' => 'required|string',
            'email' => 'required|email',
            'phone' => 'nullable|string',
            'document' => 'nullable|string'
        ]);

        // Atualiza o lead com os dados do formulário
        if ($estimate->lead) {
            $names = explode(' ', $validated['name'], 2);
            $estimate->lead->update([
                'first_name' => $names[0] ?? '',
                'last_name' => $names[1] ?? '',
                'email' => $validated['email'],
                'phone' => $validated['phone'] ?? null,
                'document' => $validated['document'] ?? null
            ]);
        }

        // Marca como aceito
        $estimate->status = \App\Enums\StatusEnum::ESTIMATE_ACCEPTED;
        $estimate->save();

        // Gera a fatura automaticamente
        return $this->generateInvoiceForAcceptedEstimate($estimate);
    }

    private function generateInvoiceForAcceptedEstimate(Estimate $estimate)
    {
        DB::beginTransaction();

        try {
            if (!$estimate->company_id && !$estimate->lead_id) {
                return response()->json([
                    'success' => false,
                    'message' => 'Não foi possível identificar o cliente ou lead para gerar a fatura.'
                ], 400);
            }

            $invoice = \App\Models\Invoice::create([
                'type' => $estimate->type,
                'company_id' => $estimate->company_id ?? null,
                'user_company_id' => $estimate->user_company_id,
                'lead_id' => $estimate->lead_id ?? null,
                'hash' => bin2hex(random_bytes(12)),
                'date' => $estimate->date ?? now()->toDateString(),
                'duedate' => $estimate->duedate ?? now()->addDays(7)->toDateString(),
                'subtotal' => $estimate->subtotal,
                'total_tax' => $estimate->total_tax,
                'discount' => $estimate->discount,
                'discount_type' => $estimate->discount_type,
                'discount_value' => $estimate->discount_value,
                'total' => $estimate->total,
                'value' => $estimate->value ?? 0,
                'status' => \App\Enums\StatusEnum::INVOICE_PENDING,
                'clientnote' => $estimate->client_note,
                'adminnote' => $estimate->admin_note,
                'coupon_id' => $estimate->coupon_id,
                'coupon_discount' => $estimate->coupon_discount ?? 0,
                'is_recurring' => $estimate->is_recurring,
                'recurrence_period' => $estimate->recurrence_period,
                'infinite_recurrence' => $estimate->infinite_recurrence,
                'total_cycles' => $estimate->total_cycles,
                'cycle_number' => 1,
                'addedfrom' => auth()->user()->id ?? null,
            ]);

            // Copia os itens do orçamento para a fatura
            if ($estimate->items) {
                foreach ($estimate->items as $item) {
                    $invoice->items()->create([
                        'name' => $item->name,
                        'description' => $item->description,
                        'quantity' => $item->quantity,
                        'unit_value' => $item->unit_value,
                        'discount' => $item->discount ?? 0,
                        'discount_type' => $item->discount_type ?? 'value',
                        'value' => $item->value,
                    ]);
                }
            }

            // Vincula a fatura ao orçamento
            $estimate->invoice_id = $invoice->id;
            $estimate->save();

            // Generate recurring invoices if this is Parcelamento with multiple cycles
            if ($invoice->is_recurring && $invoice->recurrence_period && $invoice->recurrence_period !== 'none') {
                $service = new \App\Services\InvoiceService();
                $service->generateRecurringInvoices($invoice);
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'invoice_id' => $invoice->id,
                'invoice_hash' => $invoice->hash
            ], 200);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Erro ao gerar fatura: ' . $e->getMessage()
            ], 500);
        }
    }

    public function generateInvoice(Request $request, Estimate $estimate)
    {
        // Se já existe fatura vinculada, redirecionar para ela
        if ($estimate->invoice_id) {
            return redirect()->route('admin.invoices.edit', $estimate->invoice_id);
        }

        // ✅ VALIDAÇÃO: Se é um LEAD, não pode gerar fatura sem dados completos
        if ($estimate->lead_id && !$estimate->company_id) {
            // Lead sem company_id = ainda não convertido/completo
            // Não pode gerar fatura, precisa completar o cadastro primeiro
            return response()->json([
                'success' => false,
                'error' => 'Leads precisam completar o cadastro antes de gerar fatura. Use a página pública para completar os dados.'
            ], 422);
        }

        DB::beginTransaction(); // 🛡️ Adiciona transação para segurança

        try {
            // Se o orçamento é de um Lead e não tem company_id, a fatura será vinculada ao lead
            // A conversão de Lead para Company ocorrerá apenas após efetuar um pagamento
            
            // A fatura pode ter company_id (cliente existente) OU lead_id (lead em conversão)
            // mas não pode estar vazia em ambos
            if (!$estimate->company_id && !$estimate->lead_id) {
                throw new \Exception('Não foi possível identificar o cliente ou lead para gerar a fatura. Verifique se o Lead ou Cliente está selecionado.');
            }

            // Criar nova fatura com as mesmas informações do orçamento
            $invoice = \App\Models\Invoice::create([
                'type' => $estimate->type,
                'company_id' => $estimate->company_id ?? null,
                'user_company_id' => $estimate->user_company_id,
                'hash' => bin2hex(random_bytes(12)),
                'date' => $estimate->date ?? now()->toDateString(),
                'duedate' => $estimate->duedate ?? now()->addDays(7)->toDateString(),
                'subtotal' => $estimate->subtotal,
                'total_tax' => $estimate->total_tax,
                'discount' => $estimate->discount,
                'discount_type' => $estimate->discount_type,
                'discount_value' => $estimate->discount_value,
                'total' => $estimate->total,
                'value' => $estimate->value ?? 0,
                'status' => StatusEnum::INVOICE_PENDING,
                'clientnote' => $estimate->client_note,
                'adminnote' => $estimate->admin_note,
                'coupon_id' => $estimate->coupon_id,
                'collaborator_id' => $estimate->collaborator_id,
                'lead_id' => $estimate->lead_id, // Vincular ao lead se existir
                'addedfrom' => auth()->id() ?? null,
                'is_recurring' => $estimate->is_recurring,
                'recurrence_period' => $estimate->recurrence_period,
                'infinite_recurrence' => $estimate->infinite_recurrence,
                'total_cycles' => $estimate->total_cycles,
                'cycle_number' => ($estimate->is_recurring && $estimate->recurrence_period && $estimate->recurrence_period !== 'none') ? 1 : null,
            ]);

            // Copiar items do orçamento para a fatura
            if ($estimate->estimateItems()->count() > 0) {
                foreach ($estimate->estimateItems as $item) {
                    \App\Models\InvoiceItem::create([
                        'invoice_id' => $invoice->id,
                        'name' => $item->name ?: ($item->description ?: 'Item'),
                        'description' => $item->description,
                        'unit' => $item->unit ?? 1,
                        'value' => $item->value ?? 0,
                        'tax_id' => $item->tax_id ? [$item->tax_id] : null,
                        'item_order' => $item->item_order ?? 0,
                    ]);
                }
            }

            // Vincular a fatura ao orçamento e atualizar status para "Aceito"
            $estimate->invoice_id = $invoice->id;
            $estimate->status = 'Aceito';
            $estimate->save();

            // Generate recurring invoices if this is Parcelamento with multiple cycles
            if ($invoice->is_recurring && $invoice->recurrence_period && $invoice->recurrence_period !== 'none') {
                $service = new \App\Services\InvoiceService();
                $service->generateRecurringInvoices($invoice);
            }

            DB::commit(); // ✅ Confirma as alterações

            // If this was an AJAX/JSON request (frontend fetch), return JSON with identifiers
            if ($request->wantsJson() || $request->isJson()) {
                return response()->json([
                    'success' => true,
                    'invoice_id' => $invoice->id,
                    'invoice_hash' => $invoice->hash,
                ], 200);
            }

            return redirect()->route('admin.invoices.edit', $invoice->id)->with('success', 'Fatura gerada com sucesso');
        } catch (\Throwable $e) {
            DB::rollBack(); // 🔙 Desfaz tudo se der erro (não cria cliente fantasma)
            Log::error('EstimateController@generateInvoice error', ['message' => $e->getMessage(), 'trace' => $e->getTraceAsString()]);

            if ($request->wantsJson() || $request->isJson()) {
                return response()->json(['success' => false, 'error' => 'Erro ao gerar fatura: ' . $e->getMessage()], 500);
            }

            return redirect()->route('admin.estimates.show', $estimate->id)->with('error', 'Erro ao gerar fatura: ' . $e->getMessage());
        }
    }

    /**
     * Reenviar webhook de um orçamento
     */
    public function resendWebhook(Estimate $estimate)
    {
        try {
            $estimate->load('estimateItems', 'company', 'company.users.user', 'lead');

            // Disparar webhook manualmente (permitido por ação do usuário)
            $dispatcher = app(\App\Services\Webhooks\WebhookDispatcher::class);
            
            $payload = \App\Services\Webhooks\WebhookDispatcher::buildEstimatePayload($estimate);
            
            $dispatcher->dispatch(
                eventKey: 'estimate.created',
                entityType: 'estimate',
                entityId: $estimate->id,
                payload: $payload
            );

            return response()->json([
                'success' => true,
                'message' => 'Orçamento enviado com sucesso',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => 'Erro ao reenviar webhook: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Log estimate activity manually when using withoutEvents
     */
    private function logEstimateActivity(\App\Models\Estimate $estimate, string $action): void
    {
        try {
            // Skip logging for non-relevant changes
            if ($action === 'updated') {
                $changes = $estimate->getChanges();
                $ignoredFields = ['accepted_at', 'rejected_at', 'updated_at', 'created_at'];
                $changes = array_filter($changes, function ($key) use ($ignoredFields) {
                    return !in_array($key, $ignoredFields);
                }, ARRAY_FILTER_USE_KEY);
                
                if (empty($changes)) {
                    return;
                }
            }
            
            $leadId = $estimate->lead_id ?? null;
            $status = $this->translateStatus($estimate->status ?? 'pendente');
            $duedate = $estimate->duedate
                ? \Carbon\Carbon::parse($estimate->duedate)->format('d/m/Y')
                : '-';
            $value = $estimate->total
                ? 'R$ ' . number_format($estimate->total, 2, ',', '.')
                : '-';

            $description = "ORC-{$estimate->id}\nStatus: {$status}\nVencimento: {$duedate}\nValor: {$value}";
            
            \Illuminate\Support\Facades\DB::insert(
                'INSERT INTO activity_logs (user_id, user_type, user_name, company_id, action, model_type, model_id, category, description, ip_address, user_agent, lead_id, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [
                    auth()->id(),
                    'user',
                    auth()->user() ? auth()->user()->first_name . ' ' . auth()->user()->last_name : 'Sistema',
                    auth()->user()?->company_id,
                    $action,
                    \App\Models\Estimate::class,
                    $estimate->id,
                    'estimate',
                    $description,
                    request()->ip(),
                    request()->userAgent(),
                    $leadId,
                    now(),
                ]
            );
        } catch (\Exception $e) {
            \Log::error('Failed to log estimate activity', ['exception' => $e->getMessage()]);
        }
    }

    /**
     * Translate estimate status to Portuguese
     */
    private function translateStatus(?string $status): string
    {
        $statuses = [
            'pending' => 'Pendente',
            'pendente' => 'Pendente',
            'sent' => 'Enviado',
            'enviado' => 'Enviado',
            'accepted' => 'Aceito',
            'aceito' => 'Aceito',
            'rejected' => 'Rejeitado',
            'rejeitado' => 'Rejeitado',
            'expired' => 'Expirado',
            'expirado' => 'Expirado',
            'invoiced' => 'Faturado',
            'faturado' => 'Faturado',
        ];

        return $statuses[strtolower($status ?? 'pendente')] ?? ucfirst($status ?? 'Pendente');
    }
}
