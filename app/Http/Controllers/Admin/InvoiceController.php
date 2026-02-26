<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Models\Invoice;
use App\Models\Coupon;
use App\Models\Estimate;
use App\Services\InvoiceService;
use App\Enums\StatusEnum;

class InvoiceController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'q' => 'nullable|string|max:255',
            'status' => 'nullable|string|max:255', // Allow comma-separated values like "pending,partial"
            'type' => 'nullable|string|in:Avulso,50/50,Assinatura,Parcelamento',
            'client_type' => 'nullable|string|in:lead,company',
            'dateStart' => 'nullable|date',
            'dateEnd' => 'nullable|date',
            'perPage' => 'nullable|integer|in:0,10,25,50,100,1000'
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
            'perPage' => (int) $request->input('perPage', 25)
        ];

        $query = Invoice::with(['company', 'lead', 'payments', 'parentInvoice', 'childInvoices']);

        // Apply filters
        if ($filters['q']) {
            $q = $filters['q'];
            $query->where(function ($sub) use ($q) {
                $sub->where('hash', 'like', "%{$q}%")
                    ->orWhere('id', 'like', "%{$q}%")
                    ->orWhereHas('company', function ($company) use ($q) {
                        $company->where('name', 'like', "%{$q}%");
                    })
                    ->orWhereHas('lead', function ($lead) use ($q) {
                        $lead->where('first_name', 'like', "%{$q}%")
                            ->orWhere('last_name', 'like', "%{$q}%")
                            ->orWhere('email', 'like', "%{$q}%")
                            ->orWhere('phone', 'like', "%{$q}%");
                    });
            });
        }

        if ($filters['status']) {
            $statusList = explode(',', $filters['status']);
            $query->where(function ($subQuery) use ($statusList) {
                foreach ($statusList as $status) {
                    $status = trim($status);

                    if ($status === 'pending') {
                        $subQuery->orWhere('status', StatusEnum::INVOICE_PENDING);
                    } elseif ($status === 'partial') {
                        // Faturas com pagamentos parciais
                        $subQuery->orWhere(function ($q) {
                            // 1. Faturas que são explicitamente PARTIAL (se o status foi setado)
                            $q->where('status', StatusEnum::INVOICE_PARTIAL)
                                // 2. OU Faturas PENDING que têm valor pago parcial (via cálculo)
                                ->orWhere(function ($qPendingPartial) {
                                    $qPendingPartial->where('status', StatusEnum::INVOICE_PENDING)
                                        // ✅ CORREÇÃO: Usar subconsulta (whereExists) para calcular o valor pago
                                        ->whereExists(function ($sub) {
                                            $sub->selectRaw('SUM(invoice_payments.value)')
                                                ->from('invoice_payments')
                                                ->whereColumn('invoice_payments.invoice_id', 'invoices.id')
                                                ->havingRaw('SUM(invoice_payments.value) > 0 AND SUM(invoice_payments.value) < invoices.total');
                                        });
                                });
                        });
                    } elseif ($status === 'paid') {
                        $subQuery->orWhere('status', StatusEnum::INVOICE_PAID);
                    } elseif ($status === 'cancelled') {
                        $subQuery->orWhere('status', StatusEnum::INVOICE_CANCELED);
                    } else {
                        // Map legacy status names
                        $statusMap = [
                            'pendente' => StatusEnum::INVOICE_PENDING,
                            'parcial' => StatusEnum::INVOICE_PARTIAL, // ➡️ ADICIONADO (Legacy PT-BR)
                            'pago' => StatusEnum::INVOICE_PAID,
                            'cancelado' => StatusEnum::INVOICE_CANCELED
                        ];
                        $dbStatus = $statusMap[$status] ?? $status;
                        $subQuery->orWhere('status', $dbStatus);
                    }
                }
            });
        }

        if ($filters['type']) {
            $query->where('type', $filters['type']);
        }

        // Filtro de tipo de cliente (lead ou empresa)
        if ($filters['client_type']) {
            if ($filters['client_type'] === 'lead') {
                // Apenas faturas com lead e SEM empresa
                $query->whereNotNull('lead_id')->whereNull('company_id');
            } elseif ($filters['client_type'] === 'company') {
                // Qualquer fatura com empresa, independente de ter lead também
                $query->whereNotNull('company_id');
            }
        }

        if ($filters['dateStart']) {
            $query->whereDate('date', '>=', $filters['dateStart']);
        }

        if ($filters['dateEnd']) {
            $query->whereDate('date', '<=', $filters['dateEnd']);
        }

        $orderedQuery = $query->orderBy('created_at', 'desc');

        // Se perPage é 0 ou negativo, retorna todos os registros sem paginação
        if ($filters['perPage'] <= 0) {
            $invoicesData = $orderedQuery->get();
            
            // Map invoices to add calculated status_label
            $invoicesData = $invoicesData->map(function ($invoice) {
                $paidValue = $invoice->payments ? $invoice->payments->sum('value') : 0;
                
                // Determine status_label: calculates 'partial' if partially paid
                $statusLabel = $invoice->status;
                if ($statusLabel === StatusEnum::INVOICE_PENDING && $paidValue > 0.01 && $paidValue < $invoice->total) {
                    $statusLabel = 'partial';
                }
                
                $invoice->status_label = $statusLabel;
                return $invoice;
            });

            $invoices = [
                'data' => $invoicesData->toArray(),
                'meta' => [
                    'current_page' => 1,
                    'last_page' => 1,
                    'per_page' => $invoicesData->count(),
                    'total' => $invoicesData->count(),
                    'from' => 1,
                    'to' => $invoicesData->count(),
                ],
            ];
        } else {
            $invoices = $orderedQuery->paginate($filters['perPage'])->withQueryString();
            
            // Map invoices to add calculated status_label
            $invoices->getCollection()->transform(function ($invoice) {
                $paidValue = $invoice->payments ? $invoice->payments->sum('value') : 0;
                
                // Determine status_label: calculates 'partial' if partially paid
                $statusLabel = $invoice->status;
                if ($statusLabel === StatusEnum::INVOICE_PENDING && $paidValue > 0.01 && $paidValue < $invoice->total) {
                    $statusLabel = 'partial';
                }
                
                $invoice->status_label = $statusLabel;
                return $invoice;
            });
        }

        // Calculate statistics
        $statisticsQuery = Invoice::query();

        // Apply same filters to statistics (except pagination)
        if ($filters['q']) {
            $q = $filters['q'];
            $statisticsQuery->where(function ($sub) use ($q) {
                $sub->where('hash', 'like', "%{$q}%")
                    ->orWhere('id', $q)
                    ->orWhereHas('company', function ($company) use ($q) {
                        $company->where('name', 'like', "%{$q}%");
                    })
                    ->orWhereHas('lead', function ($lead) use ($q) {
                        $lead->where('first_name', 'like', "%{$q}%")
                            ->orWhere('last_name', 'like', "%{$q}%")
                            ->orWhere('email', 'like', "%{$q}%")
                            ->orWhere('phone', 'like', "%{$q}%");
                    });
            });
        }

        if ($filters['type']) {
            $statisticsQuery->where('type', $filters['type']);
        }

        // Filtro de tipo de cliente (lead ou empresa)
        if ($filters['client_type']) {
            if ($filters['client_type'] === 'lead') {
                // Apenas faturas com lead e SEM empresa
                $statisticsQuery->whereNotNull('lead_id')->whereNull('company_id');
            } elseif ($filters['client_type'] === 'company') {
                // Qualquer fatura com empresa, independente de ter lead também
                $statisticsQuery->whereNotNull('company_id');
            }
        }

        if ($filters['dateStart']) {
            $statisticsQuery->whereDate('date', '>=', $filters['dateStart']);
        }

        if ($filters['dateEnd']) {
            $statisticsQuery->whereDate('date', '<=', $filters['dateEnd']);
        }

        $statistics = [
            'total' => $statisticsQuery->count(),
            'pending' => (clone $statisticsQuery)->where('status', StatusEnum::INVOICE_PENDING)->count(),
            'paid' => (clone $statisticsQuery)->where('status', StatusEnum::INVOICE_PAID)->count(),
            'cancelled' => (clone $statisticsQuery)->where('status', StatusEnum::INVOICE_CANCELED)->count(),
            // ➡️ ADICIONADO: Contagem para status parcial
            'partial' => (clone $statisticsQuery)->where('status', StatusEnum::INVOICE_PARTIAL)->count(),
            'total_value' => $statisticsQuery->sum('total'),
            'pending_value' => (clone $statisticsQuery)->where('status', StatusEnum::INVOICE_PENDING)->sum('total'),
            'paid_value' => (clone $statisticsQuery)->where('status', StatusEnum::INVOICE_PAID)->sum('total'),
            // ➡️ ADICIONADO: Valor para status parcial
            'partial_value' => (clone $statisticsQuery)->where('status', StatusEnum::INVOICE_PARTIAL)->sum('total'),
        ];

        return Inertia::render('admin/invoices/Index', [
            'invoices' => $invoices,
            'statistics' => $statistics,
            'filters' => $filters
        ]);
    }

    public function create()
    {
        return Inertia::render('admin/invoices/Create');
    }

    public function store(Request $request)
    {
        try {
            // Log payload for debugging
            \Log::info('InvoiceController@store - Payload received', ['payload' => $request->all()]);

            // Accept same payload as update, including items
            $data = $request->validate([
                'company_id' => 'nullable|exists:companies,id',
                'lead_id' => 'nullable|exists:leads,id',
                'user_company_id' => 'nullable|exists:companies,id',
                'type' => 'required|string',
                'invoice_date' => 'nullable|date',
                'due_date' => 'required|date',
                'agent_id' => 'nullable|exists:users,id',
                'service_id' => 'nullable|exists:services,id',
                'coupon_id' => 'nullable', // Temporariamente removido exists:coupons,id
                'discount_type' => 'nullable|string|in:none,percent,fixed,coupon',
                'discount_value' => 'nullable|numeric',
                'client_note' => 'nullable|string',
                'admin_note' => 'nullable|string',
                'infinite_recurrence' => 'nullable|boolean',
                'recurrence_period' => 'nullable|string|in:none,semanal,quinzenal,mensal,bimestral,trimestral,semestral,anual',
                'total_cycles' => 'nullable|integer|min:1',
                'send_webhook' => 'nullable|boolean',
                'items' => 'nullable|array',
                'items.*.name' => 'required_with:items|string',
                'items.*.unit' => 'nullable|numeric',
                'items.*.value' => 'nullable', // may be string from frontend, will normalize below
                'items.*.tax_id' => 'nullable|array', // Aceita array de IDs
                // 'items.*.tax_id.*' => 'exists:taxa,id', // Temporariamente removido para debug
                'items.*.taxes' => 'nullable|array', // Suporte alternativo para taxes array
                // 'items.*.taxes.*' => 'exists:taxa,id', // Temporariamente removido para debug
            ]);

            // ✅ VALIDAÇÃO: company_id OU lead_id obrigatório (não ambos null)
            if (empty($data['company_id']) && empty($data['lead_id'])) {
                return response()->json([
                    'success' => false,
                    'message' => 'Fatura deve estar vinculada a uma empresa ou lead'
                ], 422);
            }

            \Log::info('InvoiceController@store - Validation passed', ['data' => $data]);

            // Map frontend names to DB column names
            $createPayload = [
                'company_id' => $data['company_id'] ?? null,
                'lead_id' => $data['lead_id'] ?? null,
                'user_company_id' => $data['user_company_id'] ?? null,
                'type' => $data['type'],
                'date' => $data['invoice_date'] ?? null,
                'duedate' => $data['due_date'] ?? null,
                'coupon_id' => $data['coupon_id'] ?? null,
                'discount_type' => $data['discount_type'] ?? 'none',
                'discount' => isset($data['discount_value']) ? (float)$data['discount_value'] : 0,
                'clientnote' => $data['client_note'] ?? null,
                'adminnote' => $data['admin_note'] ?? null,
                'service_id' => $data['service_id'] ?? null,
                'hash' => bin2hex(random_bytes(16)),
                'subtotal' => 0,
                'total' => 0,
                'addedfrom' => auth()->id() ?? null,
                'collaborator_id' => $data['agent_id'] ?? null,
                'infinite_recurrence' => $data['infinite_recurrence'] ?? false,
                'recurrence_period' => (!empty($data['recurrence_period']) && $data['recurrence_period'] !== 'none') ? $data['recurrence_period'] : null,
                'total_cycles' => (!$data['infinite_recurrence'] && !empty($data['total_cycles'])) ? $data['total_cycles'] : null,
                'is_recurring' => (!empty($data['recurrence_period']) && $data['recurrence_period'] !== 'none'),
                'cycle_number' => (!empty($data['recurrence_period']) && $data['recurrence_period'] !== 'none') ? 1 : null,
            ];

            \Log::info('InvoiceController@store - Create payload prepared', ['payload' => $createPayload]);

            // Desabilita eventos para evitar webhook disparar antes dos items serem criados
            $invoice = Invoice::withoutEvents(function () use ($createPayload) {
                return Invoice::create($createPayload);
            });

            // Vincular serviço bidirecionalamente se fornecido
            if (!empty($data['service_id'])) {
                $service = \App\Models\Service::find($data['service_id']);
                if ($service) {
                    // Atualizar invoice_id do serviço
                    $service->update(['invoice_id' => $invoice->id]);
                    
                    \Log::info('Serviço vinculado à fatura', [
                        'service_id' => $service->id,
                        'invoice_id' => $invoice->id,
                        'type' => $invoice->type,
                    ]);
                }
            }

            // If items provided, persist and calculate totals
            if (!empty($data['items'])) {
                // Normalize items: convert Brazilian format correctly
                $items = array_map(function ($it) {
                    if (isset($it['value']) && is_string($it['value'])) {
                        $value = $it['value'];

                        // Check if it has thousand separators (dots) and decimal separator (comma)
                        if (strpos($value, '.') !== false && strpos($value, ',') !== false) {
                            // Format like "1.234,56" - remove dots, replace comma with dot
                            $value = str_replace('.', '', $value);
                            $value = str_replace(',', '.', $value);
                        } else if (strpos($value, ',') !== false) {
                            // Format like "45,00" - just replace comma with dot
                            $value = str_replace(',', '.', $value);
                        }

                        $it['value'] = floatval($value);
                    }
                    return $it;
                }, $data['items']);

                $service = new InvoiceService();
                $invoice = $service->persistItemsAndTotals($invoice, $items);
            }

            // After totals are computed, store discount information
            // Compute coupon discount if coupon selected
            $discountAmount = 0.0;
            if (!empty($data['discount_type']) && $data['discount_type'] === 'coupon' && !empty($data['coupon_id'])) {
                $coupon = Coupon::find($data['coupon_id']);
                if ($coupon) {
                    // ensure we have the latest invoice values
                    $invoice->refresh();
                    if (strtolower($coupon->type) === 'percent') {
                        $discountAmount = round(($invoice->subtotal * ((float)$coupon->value / 100.0)), 2);
                    } else {
                        $discountAmount = round((float)$coupon->value, 2);
                    }
                    $invoice->coupon_discount = $discountAmount;
                }
            } else if (!empty($data['discount_type']) && in_array($data['discount_type'], ['percent', 'fixed'])) {
                // store discount raw value and type on invoice - already set in createPayload
                $val = isset($data['discount_value']) ? (float)$data['discount_value'] : 0.0;

                // compute monetary discount amount to subtract from total
                if ($data['discount_type'] === 'percent') {
                    $discountAmount = round(($invoice->subtotal * ($val / 100.0)), 2);
                } else {
                    $discountAmount = round($val, 2);
                }
            }

            // Recalculate total considering taxes, coupon_discount and discountAmount
            if ($invoice) {
                $invoice->total = max(0, round($invoice->subtotal + $invoice->total_tax - ($invoice->coupon_discount ?? 0) - $discountAmount, 2));
                $invoice->value = $invoice->total;
                $invoice->save();
                
                // Manually log the activity since we used withoutEvents
                $this->logInvoiceActivity($invoice, 'created');
            }

            // Generate recurring invoices if this is Parcelamento with multiple cycles
            if ($invoice && $invoice->is_recurring && $invoice->recurrence_period && $invoice->recurrence_period !== 'none') {
                $service = new InvoiceService();
                $service->generateRecurringInvoices($invoice);
            }

            // If the request is JSON (frontend fetch sends Content-Type: application/json),
            // return JSON so the client can show a toast and navigate explicitly.
            if ($request->isJson()) {
                // Webhooks para invoice.created foram desabilitados
                return response()->json([
                    'success' => true,
                    'message' => 'Fatura criada',
                    'id' => $invoice->id,
                    'redirect' => route('admin.invoices.index'),
                ], 201);
            }

            // Non-JSON requests (regular browser form submit) follow the redirect flow
            return redirect()->route('admin.invoices.index')->with('success', 'Fatura criada.');
        } catch (\Throwable $e) {
            // Log full exception and payload for debugging
            \Log::error('InvoiceController@store error', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'payload' => $request->all(),
            ]);

            if ($request->isJson()) {
                return response()->json([
                    'success' => false,
                    'error' => $e->getMessage(),
                ], 500);
            }

            // Re-throw for non-json requests so default handling applies
            throw $e;
        }
    }

    public function edit(Invoice $invoice)
    {
        $invoice->load(['items', 'payments', 'company', 'lead', 'coupon', 'parentInvoice', 'childInvoices']);
        
        // Também carregar as childInvoices da parentInvoice para mostrar as irmãs
        if ($invoice->parentInvoice) {
            $invoice->parentInvoice->load('childInvoices');
        }
        
        // Add calculated status_label for partially paid invoices
        $paidValue = $invoice->payments ? $invoice->payments->sum('value') : 0;
        if ($invoice->status === StatusEnum::INVOICE_PENDING && $paidValue > 0.01 && $paidValue < $invoice->total) {
            $invoice->status_label = 'partial';
        } else {
            $invoice->status_label = $invoice->status;
        }
        
        // Add flag to indicate if this is a child invoice
        $invoice->is_child = !is_null($invoice->parent_invoice_id);
        
        // Se for fatura filha, incluir dados de recorrência do pai
        if ($invoice->is_child && $invoice->parentInvoice) {
            $invoice->parent_recurrence_period = $invoice->parentInvoice->recurrence_period;
            $invoice->parent_total_cycles = $invoice->parentInvoice->total_cycles;
        }
        
        return Inertia::render('admin/invoices/Edit', ['invoice' => $invoice]);
    }

    public function show(Invoice $invoice)
    {
        try {
            $invoice->load(['items', 'payments', 'company', 'lead', 'coupon', 'parentInvoice', 'childInvoices', 'service']);
            
            return response()->json([
                'id' => $invoice->id,
                'total' => $invoice->total,
                'status' => $invoice->status,
                'company' => $invoice->company,
                'service' => $invoice->service,
                'items' => $invoice->items,
                'payments' => $invoice->payments,
            ]);
        } catch (\Exception $e) {
            \Log::error('InvoiceController@show error', [
                'invoice_id' => $invoice->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'error' => 'Erro ao buscar fatura: ' . $e->getMessage()
            ], 500);
        }
    }

    public function update(Request $request, Invoice $invoice)
    {
        try {
            // Verificar se a fatura tem pagamentos e validar valor mínimo
            $totalPaid = $invoice->paid_amount;
            if ($totalPaid > 0) {

                // Se há items sendo enviados, calcular o novo total
                if (!empty($request->input('items')) && is_array($request->input('items'))) {
                    $service = new InvoiceService();
                    $totals = $service->calculateTotals($request->input('items'));
                    $newTotal = $totals['total'];

                    // Aplicar descontos se houver
                    $discountAmount = 0;
                    $couponDiscount = 0;

                    // Desconto por porcentagem ou valor fixo
                    if ($request->input('discount_type') === 'percent' && $request->input('discount_value')) {
                        $discountAmount = $totals['subtotal'] * ((float)$request->input('discount_value') / 100);
                    } elseif ($request->input('discount_type') === 'fixed' && $request->input('discount_value')) {
                        $discountAmount = (float)$request->input('discount_value');
                    }

                    // Desconto por cupom
                    if ($request->input('discount_type') === 'coupon' && $request->input('coupon_id')) {
                        $coupon = Coupon::find($request->input('coupon_id'));
                        if ($coupon) {
                            if (strtolower($coupon->type) === 'percent') {
                                $couponDiscount = $totals['subtotal'] * ((float)$coupon->value / 100);
                            } else {
                                $couponDiscount = (float)$coupon->value;
                            }
                        }
                    }

                    $finalTotal = $newTotal - $discountAmount - $couponDiscount;

                    if ($finalTotal < $totalPaid) {
                        $message = "Não é possível alterar o valor total da fatura para R$ " . number_format($finalTotal, 2, ',', '.') .
                            " pois já foi pago o valor de R$ " . number_format($totalPaid, 2, ',', '.') .
                            ". O novo valor total deve ser superior ao valor já pago.";

                        if ($request->isJson()) {
                            return response()->json([
                                'success' => false,
                                'message' => $message
                            ], 422);
                        }

                        return redirect()->back()->withErrors(['valor' => $message])->withInput();
                    }
                }
            }

            // Accept invoice fields and items array
            $data = $request->validate([
                'company_id' => 'nullable|exists:companies,id',
                'lead_id' => 'nullable|exists:leads,id',
                'type' => 'nullable|string',
                'invoice_date' => 'nullable|date',
                'due_date' => 'nullable|date',
                'clientnote' => 'nullable|string',
                'adminnote' => 'nullable|string',
                'agent_id' => 'nullable|exists:users,id',
                'coupon_id' => 'nullable|exists:coupons,id',
                'discount_type' => 'nullable|string|in:none,percent,fixed,coupon',
                'discount_value' => 'nullable|numeric',
                'infinite_recurrence' => 'nullable|boolean',
                'recurrence_period' => 'nullable|string|in:none,semanal,quinzenal,mensal,bimestral,trimestral,semestral,anual',
                'total_cycles' => 'nullable|integer|min:1',
                'register_payment' => 'nullable|boolean',
                'service_id' => 'nullable|exists:services,id',
                'items' => 'nullable|array',
                'items.*.name' => 'required_with:items|string',
                'items.*.description' => 'nullable|string',
                'items.*.unit' => 'nullable|numeric',
                'items.*.qty' => 'nullable|numeric', // Suporte legacy
                'items.*.value' => 'nullable', // may be string; normalize below
                'items.*.tax_id' => 'nullable|array', // Aceita array de IDs
                'items.*.tax_id.*' => 'exists:taxa,id', // Cada ID deve existir na tabela taxa
                'items.*.tax2_id' => 'nullable|numeric', // Suporte legacy
            ]);

            // ✅ VALIDAÇÃO: company_id OU lead_id obrigatório (não ambos null)
            if (empty($data['company_id']) && empty($data['lead_id'])) {
                $currentCompanyId = $invoice->company_id;
                $currentLeadId = $invoice->lead_id;
                
                // Se ambos estão vazios na request mas a fatura já tem um, mantém o existente
                if (empty($currentCompanyId) && empty($currentLeadId)) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Fatura deve estar vinculada a uma empresa ou lead'
                    ], 422);
                }
            }

            // Log dos dados recebidos para debug
            \Log::info('Invoice update data received:', [
                'invoice_id' => $invoice->id,
                'data' => $data
            ]);

            // update invoice basic fields if provided
            $updatePayload = [];

            if (array_key_exists('company_id', $data)) {
                $updatePayload['company_id'] = $data['company_id'];
            }
            if (array_key_exists('lead_id', $data)) {
                $updatePayload['lead_id'] = $data['lead_id'];
            }
            if (array_key_exists('type', $data)) {
                $updatePayload['type'] = $data['type'];
            }
            if (array_key_exists('invoice_date', $data)) {
                $updatePayload['date'] = $data['invoice_date'];
            }
            if (array_key_exists('due_date', $data)) {
                $updatePayload['duedate'] = $data['due_date'];
            }
            if (array_key_exists('clientnote', $data)) {
                $updatePayload['clientnote'] = $data['clientnote'];
            }
            if (array_key_exists('adminnote', $data)) {
                $updatePayload['adminnote'] = $data['adminnote'];
            }
            if (array_key_exists('agent_id', $data)) {
                $updatePayload['collaborator_id'] = $data['agent_id'];
            }
            if (array_key_exists('coupon_id', $data)) {
                $updatePayload['coupon_id'] = $data['coupon_id'];
            }
            if (array_key_exists('infinite_recurrence', $data)) {
                $updatePayload['infinite_recurrence'] = $data['infinite_recurrence'];
                $updatePayload['is_recurring'] = $data['infinite_recurrence'];
                $updatePayload['recurrence_period'] = $data['infinite_recurrence'] ? ($data['recurrence_period'] ?? 'mensal') : null;
                $updatePayload['total_cycles'] = $data['infinite_recurrence'] && isset($data['total_cycles']) ? $data['total_cycles'] : null;
            }
            if (array_key_exists('discount_type', $data)) {
                // save raw discount value/type; calculation applied after items persisted
                $updatePayload['discount_type'] = $data['discount_type'];
                // Ensure discount is never null - default to 0
                $updatePayload['discount'] = isset($data['discount_value']) ? (float)$data['discount_value'] : 0.0;
            }

            // Handled service_id separately with validations
            if (array_key_exists('service_id', $data)) {
                // Se está tentando vincular um service
                if (!empty($data['service_id'])) {
                    $service = \App\Models\Service::findOrFail($data['service_id']);

                    // Validações de vincular
                    if ($service->status !== 'waiting_payment') {
                        return response()->json([
                            'success' => false,
                            'message' => 'Serviço deve estar em status "Aguardando Pagamento"'
                        ], 422);
                    }

                    if ($service->invoice_id !== null) {
                        return response()->json([
                            'success' => false,
                            'message' => 'Serviço já está vinculado a uma fatura'
                        ], 422);
                    }

                    if ($invoice->status !== 'paid' && !in_array($invoice->status, [\App\Enums\StatusEnum::INVOICE_PAID, 'paid'])) {
                        return response()->json([
                            'success' => false,
                            'message' => 'Fatura deve estar paga para vincular um serviço'
                        ], 422);
                    }

                    if ($invoice->type !== '50/50') {
                        return response()->json([
                            'success' => false,
                            'message' => 'Fatura deve ser do tipo 50/50'
                        ], 422);
                    }

                    if ($invoice->parent_invoice_id !== null) {
                        return response()->json([
                            'success' => false,
                            'message' => 'Apenas a primeira fatura 50/50 pode ser vinculada a um serviço'
                        ], 422);
                    }

                    if ($service->company_id !== $invoice->company_id) {
                        return response()->json([
                            'success' => false,
                            'message' => 'Serviço e fatura devem pertencer à mesma empresa'
                        ], 422);
                    }

                    // Vincula
                    $updatePayload['service_id'] = $service->id;
                    // Note: Service status será atualizado em cascata via relacionamento

                    \Log::info('ServiceController@update: Vinculando service à invoice', [
                        'invoice_id' => $invoice->id,
                        'service_id' => $service->id,
                    ]);
                } else {
                    // Se tentando desvincular (service_id = null)
                    if ($invoice->service_id !== null) {
                        // Não pode desvincular se já foi paga
                        return response()->json([
                            'success' => false,
                            'message' => 'Não é possível desvincular fatura já paga'
                        ], 422);
                    }
                    $updatePayload['service_id'] = null;
                }
            }

            // ✅ NOVO: Guardar o valor antigo do service_id ANTES de fazer o update
            $oldServiceId = $invoice->service_id;
            $newServiceId = isset($data['service_id']) ? $data['service_id'] : $oldServiceId;

            if (!empty($updatePayload)) {
                $invoice->update($updatePayload);
            }

            // ✅ NOVO: Se o service_id foi alterado E a fatura está paga, atualizar o serviço de waiting_payment → pending
            if ($oldServiceId !== $newServiceId && !empty($newServiceId) && in_array($invoice->status, ['paid', 'pago', 'accepted'])) {
                try {
                    $newService = \App\Models\Service::find($newServiceId);
                    
                    if ($newService && $newService->status === 'waiting_payment') {
                        // Atualizar o status do serviço para pending
                        $newService->update(['status' => 'pending']);
                        
                        // Também atualizar o service_logo se existir
                        if ($newService->logoDetails) {
                            $newService->logoDetails()->update(['status' => 'pending']);
                        }
                        
                        \Log::info('Serviço atualizado de waiting_payment → pending ao vincular a fatura paga', [
                            'service_id' => $newService->id,
                            'invoice_id' => $invoice->id,
                            'invoice_status' => $invoice->status,
                        ]);
                    }
                } catch (\Exception $e) {
                    \Log::warning('Erro ao atualizar status do serviço ao vincular à fatura paga', [
                        'service_id' => $newServiceId,
                        'invoice_id' => $invoice->id,
                        'error' => $e->getMessage(),
                    ]);
                }
            }

            // persist items and recalc totals if provided
            if (!empty($data['items']) && is_array($data['items'])) {
                $items = array_map(function ($it) {
                    if (isset($it['value']) && is_string($it['value'])) {
                        $originalValue = $it['value'];

                        // Convert Brazilian format to float correctly
                        // "45,00" -> 45.00
                        // "1.234,56" -> 1234.56
                        $value = $it['value'];

                        // Check if it has thousand separators (dots) and decimal separator (comma)
                        if (strpos($value, '.') !== false && strpos($value, ',') !== false) {
                            // Format like "1.234,56" - remove dots, replace comma with dot
                            $value = str_replace('.', '', $value);
                            $value = str_replace(',', '.', $value);
                        } else if (strpos($value, ',') !== false) {
                            // Format like "45,00" - just replace comma with dot
                            $value = str_replace(',', '.', $value);
                        }
                        // If only dots, assume it's already in English format

                        $it['value'] = floatval($value);

                        // Log the conversion for debugging
                        \Log::info('Value conversion:', [
                            'original' => $originalValue,
                            'processed' => $value,
                            'final' => $it['value']
                        ]);
                    }
                    return $it;
                }, $data['items']);

                $service = new InvoiceService();
                $invoice = $service->persistItemsAndTotals($invoice, $items);
            }

            // After totals are computed, recompute coupon_discount or discount effect
            $discountAmount = 0.0;
            if (!empty($data['discount_type']) && $data['discount_type'] === 'coupon' && !empty($data['coupon_id'])) {
                $coupon = Coupon::find($data['coupon_id']);
                if ($coupon) {
                    $invoice->refresh();
                    if (strtolower($coupon->type) === 'percent') {
                        $discountAmount = round(($invoice->subtotal * ((float)$coupon->value / 100.0)), 2);
                    } else {
                        $discountAmount = round((float)$coupon->value, 2);
                    }
                    $invoice->coupon_discount = $discountAmount;
                }
            } else if (!empty($data['discount_type']) && in_array($data['discount_type'], ['percent', 'fixed'])) {
                $val = isset($data['discount_value']) ? (float)$data['discount_value'] : 0.0;
                $invoice->discount = $val;
                $invoice->discount_type = $data['discount_type'];
                $invoice->refresh();
                if ($data['discount_type'] === 'percent') {
                    $discountAmount = round(($invoice->subtotal * ($val / 100.0)), 2);
                } else {
                    $discountAmount = round($val, 2);
                }
            }

            if ($invoice) {
                $invoice->refresh();
                $invoice->total = max(0, round($invoice->subtotal + $invoice->total_tax - ($invoice->coupon_discount ?? 0) - $discountAmount, 2));
                $invoice->value = $invoice->total;

                // Validação final: verificar se o total final não é menor que o valor pago
                $totalPaid = $invoice->paid_amount;
                if ($totalPaid > 0 && $invoice->total < $totalPaid) {
                    $message = "Não é possível alterar o valor total da fatura para R$ " . number_format($invoice->total, 2, ',', '.') .
                        " pois já foi pago o valor de R$ " . number_format($totalPaid, 2, ',', '.') .
                        ". O novo valor total deve ser superior ao valor já pago.";

                    if ($request->isJson()) {
                        return response()->json([
                            'success' => false,
                            'message' => $message
                        ], 422);
                    }

                    return redirect()->back()->withErrors(['valor' => $message])->withInput();
                }

                $invoice->save();
            }

            // Handle JSON requests (fetch from frontend)
            if ($request->isJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Fatura atualizada com sucesso!',
                    'invoice' => $invoice,
                    'redirect' => route('admin.invoices.index'),
                ]);
            }

            return redirect()->route('admin.invoices.edit', $invoice->id)->with('success', 'Fatura atualizada.');
        } catch (\Throwable $e) {
            // Log full exception for debugging
            \Log::error('InvoiceController@update error', [
                'invoice_id' => $invoice->id,
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'payload' => $request->all(),
            ]);

            if ($request->isJson()) {
                return response()->json([
                    'success' => false,
                    'error' => $e->getMessage(),
                    'message' => 'Erro interno do servidor: ' . $e->getMessage(),
                ], 500);
            }

            // Re-throw for non-json requests so default handling applies
            throw $e;
        }
    }

    public function destroy(Invoice $invoice)
    {
        try {
            // Check if this is a child invoice (parcela/assinatura filha)
            if ($invoice->parent_invoice_id) {
                return back()->with('error', 'Faturas filhas (parcelas/assinaturas) não podem ser deletadas, apenas canceladas.');
            }

            // Prevent deletion if invoice has any paid payments
            $totalPaid = $invoice->payments ? $invoice->payments->sum('value') : 0;
            if ($totalPaid > 0) {
                return back()->with('error', 'Não é possível remover uma fatura que possui pagamentos registrados.');
            }

            // PARCELAMENTO RULES
            if ($invoice->type === 'Parcelamento') {
                $childInvoices = Invoice::where('parent_invoice_id', $invoice->id)->get();
                
                // Check if all child invoices are pending
                $allPending = $childInvoices->every(function ($child) {
                    return strtolower($child->status) === 'pending' || strtolower($child->status) === 'pendente';
                });
                
                if (!$allPending) {
                    return back()->with('error', 'Parcelamento só pode ser deletado se todas as parcelas estiverem com status pendente.');
                }
                
                // Delete all child invoices (parcelas)
                foreach ($childInvoices as $child) {
                    $child->items()->delete();
                    $child->delete();
                }
            }
            
            // ASSINATURA RULES
            if ($invoice->type === 'Assinatura') {
                $childInvoices = Invoice::where('parent_invoice_id', $invoice->id)->get();
                
                // Check if any child invoice is paid
                $anyPaid = $childInvoices->some(function ($child) {
                    return strtolower($child->status) === 'paid' || strtolower($child->status) === 'pago';
                });
                
                if ($anyPaid) {
                    return back()->with('error', 'Assinatura não pode ser deletada se alguma fatura filha tiver sido paga.');
                }
                
                // Check if any child invoice is canceled
                $anyCanceled = $childInvoices->some(function ($child) {
                    return strtolower($child->status) === 'canceled' || strtolower($child->status) === 'cancelado';
                });
                
                if ($anyCanceled) {
                    return back()->with('error', 'Assinatura não pode ser deletada se tiver filha cancelada. Existe histórico de cancelamento.');
                }
                
                // Delete all child invoices (faturas filhas) - only if all are pending
                // At this point, all children are pending
                foreach ($childInvoices as $child) {
                    $child->items()->delete();
                    $child->delete();
                }
            }

            // Delete all invoice items first
            $invoice->items()->delete();

            // Remove invoice_id from related estimates and reset their status to pending
            Estimate::where('invoice_id', $invoice->id)->update([
                'invoice_id' => null,
                'status' => 'pending'
            ]);

            $invoice->delete();
            return redirect()->route('admin.invoices.index')->with('success', 'Fatura removida com sucesso.');
        } catch (\Exception $e) {
            return back()->with('error', 'Erro ao remover fatura: ' . $e->getMessage());
        }
    }

    /**
     * Cancel a child invoice (parcela/assinatura filha)
     * Applies rules for cascading cancellation
     */
    public function cancel(Invoice $invoice)
    {
        try {
            // Check if this is a child invoice (filha) OR parent with pending children to cancel
            $isChild = $invoice->parent_invoice_id !== null;
            $isParentWithNonPendingChildren = !$isChild && $invoice->type === 'Parcelamento' && 
                Invoice::where('parent_invoice_id', $invoice->id)
                    ->whereNotIn('status', ['pending', 'pendente'])
                    ->exists();
            
            if (!$isChild && !$isParentWithNonPendingChildren) {
                return back()->with('error', 'Apenas faturas filhas (parcelas/assinaturas) podem ser canceladas. Use delete para faturas pai.');
            }

            // If it's a child, check if already paid
            if ($isChild) {
                if ($invoice->payments && $invoice->payments->sum('value') > 0) {
                    return back()->with('error', 'Não é possível cancelar uma fatura que já foi paga.');
                }
                
                // Mark this invoice as cancelled
                $invoice->update(['status' => 'canceled']);

                // PARCELAMENTO CASCADE RULE: Cancel all future parcelas
                $parent = $invoice->parentInvoice;
                if ($parent && $parent->type === 'Parcelamento') {
                    // Find the cycle number of the current invoice
                    $currentCycleNumber = $invoice->cycle_number ?? 0;
                    
                    // Cancel all invoices with higher cycle numbers
                    Invoice::where('parent_invoice_id', $parent->id)
                        ->where('cycle_number', '>', $currentCycleNumber)
                        ->whereIn('status', ['pending', 'pendente'])
                        ->update(['status' => 'canceled']);
                }

                // ASSINATURA RULE: Stop generating new invoices
                if ($parent && $parent->type === 'Assinatura') {
                    // Mark parent as inactive so no new invoices are generated
                    $parent->update(['is_recurring' => false]);
                }
                
                return redirect()->route('admin.invoices.index')->with('success', 'Fatura cancelada com sucesso.');
            }
            
            // If it's a parent, cancel pending children
            if ($isParentWithNonPendingChildren) {
                // Cancel all pending children
                Invoice::where('parent_invoice_id', $invoice->id)
                    ->whereIn('status', ['pending', 'pendente'])
                    ->update(['status' => 'canceled']);
                
                return redirect()->route('admin.invoices.index')->with('success', 'Parcelas canceladas com sucesso.');
            }
            
            return back()->with('error', 'Não foi possível processar o cancelamento.');
        } catch (\Exception $e) {
            return back()->with('error', 'Erro ao cancelar fatura: ' . $e->getMessage());
        }
    }

    /**
     * Buscar pagamentos de uma fatura específica
     */
    public function payments(Invoice $invoice)
    {
        $payments = $invoice->payments()->orderBy('date', 'desc')->get();

        return response()->json([
            'payments' => $payments
        ]);
    }

    /**
     * Reenviar webhook de uma fatura
     */
    public function resendWebhook(Invoice $invoice)
    {
        try {
            $invoice->load('items', 'company', 'company.users.user');

            // Disparar webhook manualmente (permitido por ação do usuário)
            $dispatcher = app(\App\Services\Webhooks\WebhookDispatcher::class);
            
            $payload = \App\Services\Webhooks\WebhookDispatcher::buildInvoicePayload($invoice);
            
            $dispatcher->dispatch(
                eventKey: 'invoice.created',
                entityType: 'invoice',
                entityId: $invoice->id,
                payload: $payload
            );

            return response()->json([
                'success' => true,
                'message' => 'Fatura enviada com sucesso',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => 'Erro ao reenviar webhook: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Cancelar uma assinatura infinita
     * Regras:
     * - Fatura Filha + Status = Pending: Cancela filha + Desativa infinite_recurrence da mestre
     * - Fatura Filha + Status ≠ Pending: APENAS Desativa infinite_recurrence da mestre
     * - Fatura Mestre + Status = Pending: Cancela mestre + Desativa infinite_recurrence + Limpa recorrência
     * - Fatura Mestre + Status ≠ Pending: APENAS Desativa infinite_recurrence
     */
    public function cancelSubscription(Invoice $invoice)
    {
        try {
            // Validações
            if ($invoice->type !== 'Assinatura') {
                return response()->json([
                    'success' => false,
                    'message' => 'Apenas assinaturas podem ser canceladas por este método'
                ], 422);
            }

            // Verificar se é recorrência infinita ou tem configuração de recorrência
            if (!$invoice->infinite_recurrence && !$invoice->recurrence_period) {
                return response()->json([
                    'success' => false,
                    'message' => 'Esta assinatura não possui configuração de recorrência'
                ], 422);
            }

            // Se for filha (tem parent_invoice_id)
            if ($invoice->parent_invoice_id !== null) {
                $master = $invoice->parentInvoice;
                
                // Apenas muda status para canceled se o status atual for pending
                $updateChildData = [];
                if ($invoice->status === StatusEnum::INVOICE_PENDING) {
                    $updateChildData['status'] = StatusEnum::INVOICE_CANCELED;
                }
                
                // SEMPRE limpar recorrência na filha quando cancelada
                $updateChildData['infinite_recurrence'] = false;
                $updateChildData['is_recurring'] = false;
                $updateChildData['recurrence_period'] = null;
                
                if (!empty($updateChildData)) {
                    $invoice->update($updateChildData);
                }
                
                // Sempre desativa infinite_recurrence da mestre para parar futuras gerações
                if ($master) {
                    // Contar quantas filhas a mestre tem + 1 para a mestre (para atualizar total_cycles)
                    $totalChildrenGenerated = $master->childInvoices()->count();
                    $totalCycles = $totalChildrenGenerated + 1;  // +1 para contar a master também
                    
                    // Desativa a mestre e atualiza total_cycles
                    $master->update([
                        'infinite_recurrence' => false,
                        'total_cycles' => $totalCycles
                    ]);
                    
                    // IMPORTANTE: Limpa TODAS as filhas já criadas para garantir que nenhuma gere sub-filhas
                    $master->childInvoices()->update([
                        'infinite_recurrence' => false,
                        'is_recurring' => false,
                        'recurrence_period' => null
                    ]);
                    
                    \Illuminate\Support\Facades\Log::info('✓ Subscription stopped (child invoice)', [
                        'child_invoice_id' => $invoice->id,
                        'child_previous_status' => $invoice->getOriginal('status'),
                        'child_new_status' => $invoice->status,
                        'parent_invoice_id' => $master->id,
                        'total_child_invoices_cleaned' => $totalChildrenGenerated,
                        'total_cycles_updated_to' => $totalCycles,
                        'user_id' => auth()->id()
                    ]);
                }
                
                $responseMessage = $invoice->status === StatusEnum::INVOICE_CANCELED
                    ? 'Fatura filha cancelada e assinatura parada com sucesso'
                    : 'Assinatura parada com sucesso. Nenhuma nova fatura será gerada';
                
                return response()->json([
                    'success' => true,
                    'message' => $responseMessage
                ]);
            } else {
                // É fatura mestre
                // Contar quantas filhas foram geradas + 1 para a mestre
                $totalChildrenGenerated = $invoice->childInvoices()->count();
                $totalCycles = $totalChildrenGenerated + 1;  // +1 para contar a master também
                
                $updateMasterData = [
                    'infinite_recurrence' => false,
                    'total_cycles' => $totalCycles  // Atualizar total_cycles com quantidade de filhas + 1 (master)
                ];
                
                // Apenas muda status para canceled se o status atual for pending
                if ($invoice->status === StatusEnum::INVOICE_PENDING) {
                    $updateMasterData['status'] = StatusEnum::INVOICE_CANCELED;
                    $updateMasterData['is_recurring'] = false;
                    $updateMasterData['recurrence_period'] = null;
                }
                
                $invoice->update($updateMasterData);
                
                // IMPORTANTE: Limpa TODAS as filhas já criadas para garantir que nenhuma gere sub-filhas
                $invoice->childInvoices()->update([
                    'infinite_recurrence' => false,
                    'is_recurring' => false,
                    'recurrence_period' => null
                ]);
                
                \Illuminate\Support\Facades\Log::info('✓ Subscription stopped (master invoice)', [
                    'invoice_id' => $invoice->id,
                    'previous_status' => $invoice->getOriginal('status'),
                    'new_status' => $invoice->status,
                    'total_child_invoices_cleaned' => $totalChildrenGenerated,
                    'total_cycles_updated_to' => $totalCycles,
                    'user_id' => auth()->id()
                ]);
                
                $responseMessage = $invoice->status === StatusEnum::INVOICE_CANCELED
                    ? 'Assinatura cancelada com sucesso. Nenhuma nova fatura será gerada'
                    : 'Assinatura parada com sucesso. Nenhuma nova fatura será gerada';
                
                return response()->json([
                    'success' => true,
                    'message' => $responseMessage
                ]);
            }
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => 'Erro ao cancelar assinatura: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Log invoice activity manually when using withoutEvents
     */
    private function logInvoiceActivity(Invoice $invoice, string $action): void
    {
        try {
            // Skip logging for non-relevant changes
            if ($action === 'updated') {
                $changes = $invoice->getChanges();
                $ignoredFields = ['updated_at', 'created_at', 'idempotency_lock_at'];
                $changes = array_filter($changes, function ($key) use ($ignoredFields) {
                    return !in_array($key, $ignoredFields);
                }, ARRAY_FILTER_USE_KEY);
                
                if (empty($changes)) {
                    return;
                }
            }
            
            $leadId = $invoice->lead_id ?? null;
            $status = $this->translateStatus($invoice->status ?? 'aberta');
            $duedate = $invoice->duedate
                ? \Carbon\Carbon::parse($invoice->duedate)->format('d/m/Y')
                : '-';
            $value = $invoice->value
                ? 'R$ ' . number_format($invoice->value, 2, ',', '.')
                : '-';

            $description = "#$invoice->id\nStatus: {$status}\nVencimento: {$duedate}\nValor: {$value}";
            
            \Illuminate\Support\Facades\DB::insert(
                'INSERT INTO activity_logs (user_id, user_type, user_name, company_id, action, model_type, model_id, category, description, ip_address, user_agent, lead_id, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [
                    auth()->id(),
                    'user',
                    auth()->user() ? auth()->user()->first_name . ' ' . auth()->user()->last_name : 'Sistema',
                    auth()->user()?->company_id,
                    $action,
                    Invoice::class,
                    $invoice->id,
                    'invoice',
                    $description,
                    request()->ip(),
                    request()->userAgent(),
                    $leadId,
                    now(),
                ]
            );
        } catch (\Exception $e) {
            \Log::error('Failed to log invoice activity', ['exception' => $e->getMessage()]);
        }
    }

    /**
     * Translate invoice status to Portuguese
     */
    private function translateStatus(?string $status): string
    {
        $statuses = [
            'open' => 'Aberta',
            'aberta' => 'Aberta',
            'pending' => 'Pendente',
            'pendente' => 'Pendente',
            'paid' => 'Paga',
            'paga' => 'Paga',
            'partial' => 'Parcial',
            'parcial' => 'Parcial',
            'overdue' => 'Vencida',
            'vencida' => 'Vencida',
            'cancelled' => 'Cancelada',
            'cancelada' => 'Cancelada',
        ];

        return $statuses[strtolower($status ?? 'aberta')] ?? ucfirst($status ?? 'Aberta');
    }
}
