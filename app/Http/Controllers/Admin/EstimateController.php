<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Models\Estimate;

class EstimateController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'q' => 'nullable|string|max:255',
            'status' => 'nullable|string|max:50',
            'type' => 'nullable|string|max:50',
            'dateStart' => 'nullable|date',
            'dateEnd' => 'nullable|date',
            'perPage' => 'nullable|integer|min:5|max:100'
        ]);

        $filters = [
            'q' => $request->input('q'),
            'status' => $request->input('status'),
            'type' => $request->input('type'),
            'dateStart' => $request->input('dateStart'),
            'dateEnd' => $request->input('dateEnd'),
            'perPage' => $request->input('perPage', 10),
        ];

        $query = Estimate::with(['items', 'company', 'lead']);

        if ($filters['q']) {
            $q = $filters['q'];
            $query->where(function ($sub) use ($q) {
                $sub->where('hash', 'like', "%{$q}%")
                    ->orWhere('id', $q)
                    ->orWhere('client_note', 'like', "%{$q}%");
            });
        }

        // Handle status filter - now status values are stored in Portuguese
        if ($filters['status']) {
            if ($filters['status'] === 'pendente' || $filters['status'] === 'pending') {
                // Pending (pendente): status = 'pendente' only
                $query->where('status', 'pendente');
            } else {
                // For other statuses (aceito, recusado, expirado) filter by exact status
                $query->where('status', $filters['status']);
            }
        }

        if ($filters['type']) {
            $query->where('type', $filters['type']);
        }

        if ($filters['dateStart']) {
            $query->whereDate('date', '>=', $filters['dateStart']);
        }

        if ($filters['dateEnd']) {
            $query->whereDate('date', '<=', $filters['dateEnd']);
        }

        $estimates = $query->orderBy('created_at', 'desc')
                           ->paginate($filters['perPage'])
                           ->withQueryString();

        // Calculate statistics (apply same filters except pagination)
        $statisticsQuery = Estimate::query();

        if ($filters['q']) {
            $q = $filters['q'];
            $statisticsQuery->where(function ($sub) use ($q) {
                $sub->where('hash', 'like', "%{$q}%")
                    ->orWhere('id', $q)
                    ->orWhere('client_note', 'like', "%{$q}%");
            });
        }

        if ($filters['type']) {
            $statisticsQuery->where('type', $filters['type']);
        }

        if ($filters['dateStart']) {
            $statisticsQuery->whereDate('date', '>=', $filters['dateStart']);
        }

        if ($filters['dateEnd']) {
            $statisticsQuery->whereDate('date', '<=', $filters['dateEnd']);
        }

        $today = date('Y-m-d');

        // Statistics now use stored status values (Portuguese)
        $statistics = [
            'total' => $statisticsQuery->count(),
            'pending' => (clone $statisticsQuery)->where('status', 'pendente')->count(),
            'accepted' => (clone $statisticsQuery)->where('status', 'aceito')->count(),
            'rejected' => (clone $statisticsQuery)->where('status', 'recusado')->count(),
            'expired' => (clone $statisticsQuery)->where('status', 'expirado')->count(),
            'total_value' => $statisticsQuery->sum('total'),
            'pending_value' => (clone $statisticsQuery)->where('status', 'pendente')->sum('total'),
            'accepted_value' => (clone $statisticsQuery)->where('status', 'aceito')->sum('total')
        ];

        return Inertia::render('admin/estimates/Index', [
            'estimates' => $estimates,
            'statistics' => $statistics,
            'filters' => $filters,
        ]);
    }

    public function create()
    {
        return Inertia::render('admin/estimates/Create');
    }

    public function store(Request $request)
    {
        try {
            $data = $request->validate([
                'type' => 'nullable|string',
                // client can be a company or a lead; at least one must be provided
                'company_id' => 'nullable|exists:companies,id',
                'lead_id' => 'nullable|exists:leads,id',
                'user_company_id' => 'nullable|exists:companies,id',
                'date' => 'nullable|date',
                'duedate' => 'nullable|date',
                'status' => 'nullable|string|in:pendente,aceito,recusado,expirado',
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
                'items.*.taxes' => 'nullable|array',
            ]);

            // Validate that at least one of company_id or lead_id is provided
            if (empty($data['company_id']) && empty($data['lead_id'])) {
                return response()->json(['success' => false, 'error' => 'Informe a empresa ou selecione um lead'], 422);
            }

            // Map agent_id to collaborator_id for database consistency
            if (isset($data['agent_id'])) {
                $data['collaborator_id'] = $data['agent_id'];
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
            // Set default status to 'pendente' if not provided
            if (!isset($data['status']) || $data['status'] === null) {
                $data['status'] = 'pendente';
            }

            $data['hash'] = bin2hex(random_bytes(12));
            $estimate = Estimate::create($data);

            // If items were provided, persist them and calculate totals
            if (!empty($data['items']) && is_array($data['items'])) {
                $subtotal = 0;
                $totalTax = 0;

                foreach ($data['items'] as $index => $itemData) {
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
                return response()->json(['success' => true, 'id' => $estimate->id, 'redirect' => route('admin.estimates.index')], 201);
            }

            return redirect()->route('admin.estimates.index')->with('success', 'Orçamento criado.');
        } catch (\Throwable $e) {
            // If validation failed, return the validation errors in a structured response
            if ($e instanceof \Illuminate\Validation\ValidationException) {
                \Log::warning('EstimateController@store validation failed', ['errors' => $e->errors(), 'payload' => $request->all()]);
                if ($request->isJson()) {
                    return response()->json(['success' => false, 'errors' => $e->errors()], 422);
                }
                return redirect()->back()->withErrors($e->errors())->withInput();
            }

            \Log::error('EstimateController@store error', ['message' => $e->getMessage(), 'trace' => $e->getTraceAsString(), 'payload' => $request->all()]);
            if ($request->isJson()) {
                return response()->json(['success' => false, 'error' => $e->getMessage()], 500);
            }
            throw $e;
        }
    }

    public function edit(Estimate $estimate)
    {
        $estimate->load('items');
        return Inertia::render('admin/estimates/Edit', ['estimate' => $estimate]);
    }

    public function update(Request $request, Estimate $estimate)
    {
        $data = $request->validate([
            'type' => 'nullable|string',
            'company_id' => 'nullable|exists:companies,id',
            'lead_id' => 'nullable|exists:leads,id',
            'user_company_id' => 'nullable|exists:companies,id',
            'date' => 'nullable|date',
            'expiry_date' => 'nullable|date',
            'subtotal' => 'nullable|numeric',
            'total_tax' => 'nullable|numeric',
            'discount' => 'nullable|numeric',
            'total' => 'nullable|numeric',
            'client_note' => 'nullable|string',
            'admin_note' => 'nullable|string',
        ]);

        $estimate->update($data);

        return redirect()->route('admin.estimates.index')->with('success', 'Orçamento atualizado.');
    }

    public function destroy(Estimate $estimate)
    {
        $estimate->delete();
        return redirect()->route('admin.estimates.index')->with('success', 'Orçamento removido.');
    }

    public function show(Estimate $estimate)
    {
        $estimate->load('items');
        return Inertia::render('admin/estimates/Show', ['estimate' => $estimate]);
    }

    public function accept(Request $request, Estimate $estimate)
    {
        $estimate->status = 'aceito';
        $estimate->save();
        return redirect()->route('admin.estimates.show', $estimate->id)->with('success', 'Orçamento aceito');
    }

    public function generateInvoice(Estimate $estimate)
    {
        // Se já existe fatura vinculada, redirecionar para ela
        if ($estimate->invoice_id) {
            return redirect()->route('admin.invoices.edit', $estimate->invoice_id);
        }

        try {
            // Criar nova fatura com as mesmas informações do orçamento
            $invoice = \App\Models\Invoice::create([
                'type' => $estimate->type,
                'company_id' => $estimate->company_id,
                'user_company_id' => $estimate->user_company_id,
                'hash' => bin2hex(random_bytes(12)),
                'date' => $estimate->date,
                'duedate' => $estimate->duedate,
                'subtotal' => $estimate->subtotal,
                'total_tax' => $estimate->total_tax,
                'discount' => $estimate->discount,
                'discount_type' => $estimate->discount_type,
                'discount_value' => $estimate->discount_value,
                'total' => $estimate->total,
                'status' => 'pendente',
                'clientnote' => $estimate->client_note,
                'adminnote' => $estimate->admin_note,
                'coupon_id' => $estimate->coupon_id,
                'collaborator_id' => $estimate->collaborator_id,
                'is_recurring' => $estimate->is_recurring,
                'recurrence_period' => $estimate->recurrence_period,
                'infinite_recurrence' => $estimate->infinite_recurrence,
                'total_cycles' => $estimate->total_cycles,
            ]);

            // Copiar items do orçamento para a fatura
            if ($estimate->estimateItems()->count() > 0) {
                foreach ($estimate->estimateItems as $item) {
                    \App\Models\InvoiceItem::create([
                        'invoice_id' => $invoice->id,
                        'name' => $item->name,
                        'description' => $item->description,
                        'unit' => $item->unit,
                        'value' => $item->value,
                        'tax_id' => $item->tax_id ? [$item->tax_id] : null,
                        'item_order' => $item->item_order,
                    ]);
                }
            }

            // Vincular a fatura ao orçamento
            $estimate->invoice_id = $invoice->id;
            $estimate->save();

            return redirect()->route('admin.invoices.edit', $invoice->id)->with('success', 'Fatura gerada com sucesso');
        } catch (\Throwable $e) {
            \Log::error('EstimateController@generateInvoice error', ['message' => $e->getMessage(), 'trace' => $e->getTraceAsString()]);
            return redirect()->route('admin.estimates.show', $estimate->id)->with('error', 'Erro ao gerar fatura');
        }
    }
}

