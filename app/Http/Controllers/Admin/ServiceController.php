<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Service;
use App\Models\ServiceLogo;
use App\Models\Company;
use App\Models\User;
use App\Http\Requests\StoreServiceLogoRequest;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ServiceController extends Controller
{
    public function index(Request $request)
    {
        try {
            // Get params
            $q = trim($request->input('q', ''));
            $status = $request->input('status', '');
            $priority = $request->input('priority', '');
            $perPage = (int) ($request->input('perPage') ?? $request->input('per_page') ?? 25);

            // Ensure perPage is valid
            if (!in_array($perPage, [10, 25, 50, 100])) {
                $perPage = 25;
            }

            \Log::info('ServiceController@index', [
                'q' => $q,
                'status' => $status,
                'priority' => $priority,
                'perPage' => $perPage,
            ]);

            // Define data padrão baseada em São Paulo (3 meses)
            $today = now('America/Sao_Paulo');
            $dateStart = $today->copy()->subMonth()->startOfMonth()->format('Y-m-d');
            $dateEnd = $today->copy()->addMonth()->endOfMonth()->format('Y-m-d');

            // Query service_logos
            $query = ServiceLogo::with([
                'service.company',
                'service.collaborator',
                'service.creator'
            ])
            ->whereHas('service', function ($subQuery) {
                $subQuery->where('type', 'logo');
            });

            // Apply search filter
            if (!empty($q)) {
                $query->where(function ($searchQuery) use ($q) {
                    $searchQuery->whereHas('service', function ($subQuery) use ($q) {
                        $subQuery->where('services.id', 'like', "%{$q}%");
                    })
                    ->orWhereHas('service.company', function ($subQuery) use ($q) {
                        $subQuery->where('companies.name', 'like', "%{$q}%");
                    })
                    ->orWhereHas('service.collaborator', function ($subQuery) use ($q) {
                        $subQuery->where('first_name', 'like', "%{$q}%")
                                 ->orWhere('last_name', 'like', "%{$q}%");
                    })
                    ->orWhere('service_logos.id', 'like', "%{$q}%");
                });
            }

            // Apply status filter
            if (!empty($status)) {
                $query->where('status', $status);
            }

            // Apply priority filter
            if (!empty($priority)) {
                $query->where('priority', $priority);
            }

            // Date range filter
            $query->whereBetween('service_logos.created_at', [$dateStart . ' 00:00:00', $dateEnd . ' 23:59:59']);

            // Calculate statistics from complete query
            $statsQuery = clone $query;
            $statistics = [
                'total' => $statsQuery->count(),
                'pending' => (clone $statsQuery)->where('status', 'pending')->count(),
                'in_progress' => (clone $statsQuery)->where('status', 'in_progress')->count(),
                'awaiting_review' => (clone $statsQuery)->where('status', 'awaiting_review')->count(),
                'rejected' => (clone $statsQuery)->where('status', 'rejected')->count(),
                'completed' => (clone $statsQuery)->where('status', 'completed')->count(),
            ];

            // Paginate results
            $serviceLogos = $query->orderByRaw("
                CASE 
                    WHEN status = 'rejected' THEN 1
                    WHEN status = 'in_progress' THEN 2
                    WHEN status = 'pending' THEN 3
                    WHEN status = 'awaiting_review' THEN 4
                    WHEN status = 'waiting_payment' THEN 5
                    WHEN status = 'completed' THEN 6
                    WHEN status = 'canceled' THEN 7
                    ELSE 8
                END ASC,
                CASE
                    WHEN priority = 'urgent' THEN 1
                    WHEN priority = 'high' THEN 2
                    WHEN priority = 'medium' THEN 3
                    WHEN priority = 'low' THEN 4
                    ELSE 5
                END ASC,
                service_logos.created_at DESC
            ")->paginate($perPage);

            $companies = Company::select('id', 'name')->orderBy('name')->get();

            return Inertia::render('admin/services/index', [
                'services' => $serviceLogos,
                'filters' => [
                    'q' => $q,
                    'status' => $status,
                    'priority' => $priority,
                    'perPage' => $perPage,
                ],
                'companies' => $companies,
                'statistics' => $statistics,
            ]);
        } catch (\Throwable $exception) {
            \Log::error('ServiceController@index - Error', [
                'message' => $exception->getMessage(),
                'file' => $exception->getFile(),
                'line' => $exception->getLine(),
            ]);
            throw $exception;
        }
    }

    /**
     * Show the form for creating a new service
     */
    public function create()
    {
        $companies = Company::select('id', 'name')->orderBy('name')->get();

        return Inertia::render('admin/services/create', [
            'companies' => $companies,
            'priorities' => [
                'low' => 'Baixa',
                'medium' => 'Média',
                'high' => 'Alta',
                'urgent' => 'Urgente',
            ],
            'types' => [
                'development' => 'Desenvolver',
                'vectorization' => 'Vetorizar',
            ],
        ]);
    }

    /**
     * Store a newly created service in storage
     */
    public function store(StoreServiceLogoRequest $request)
    {
        try {
            // Status pode ser 'pending' (padrão) ou 'waiting_payment' (se marcado)
            $status = $request->input('service_status', 'pending');
            
            // Valida se status é permitido
            if (!in_array($status, ['pending', 'waiting_payment'])) {
                $status = 'pending';
            }

            // Create service
            $service = Service::create([
                'company_id' => $request->company_id,
                'user_id' => auth()->id(),
                'collaborator_id' => null,
                'type' => 'logo',
                'status' => $status,
                'invoice_id' => null,
                'credits_spent' => 0,
            ]);

            // Create logo details
            ServiceLogo::create([
                'service_id' => $service->id,
                'type' => $request->type ?? 'development',
                'status' => 'pending',
                'priority' => $request->priority ?? 'low',
                'logo_elements' => $request->logo_elements,
                'products_description' => $request->products_description,
                'long_term_goals' => $request->long_term_goals,
                'logo_reason' => $request->logo_reason,
                'desired_feelings' => $request->desired_feelings,
                'main_competitors' => $request->main_competitors,
                'competitors_differentials' => $request->competitors_differentials,
                'target_audience' => $request->target_audience,
                'preferred_style' => $request->preferred_style,
                'preferred_colors' => $request->preferred_colors,
                'colors_to_avoid' => $request->colors_to_avoid,
                'inspiring_logos' => $request->inspiring_logos,
                'inspiring_logos_observations' => $request->inspiring_logos_observations,
                'typography_style' => $request->typography_style,
                'reference_file_path' => $request->reference_file_path,
            ]);

            // Load the logoDetails relation explicitly
            $service->load('logoDetails');

            // Calculate and update term after both service and logo details are created
            $term = $service->calculateTerm();
            
            $service->update([
                'term' => $term,
            ]);

            return redirect()->route('admin.services.index')
                ->with('success', 'Solicitação de logo criada com sucesso!');
        } catch (\Exception $e) {
            \Log::error('Erro ao criar serviço: ' . $e->getMessage(), [
                'exception' => $e,
                'request_data' => $request->validated(),
            ]);

            return redirect()->back()
                ->with('error', 'Erro ao criar solicitação: ' . $e->getMessage())
                ->withInput();
        }
    }

    /**
     * Show the form for editing the specified service
     */
    public function edit(Service $service)
    {
        $service->load(['company', 'collaborator', 'logoDetails']);
        $companies = Company::select('id', 'name')->orderBy('name')->get();
        $collaborators = User::where('role', '!=', 'user')
            ->select('id', 'name')
            ->orderBy('name')
            ->get();

        return Inertia::render('admin/services/edit', [
            'service' => $service,
            'companies' => $companies,
            'collaborators' => $collaborators,
            'statuses' => [
                'pending' => 'Pendente',
                'in_progress' => 'Em Andamento',
                'completed' => 'Concluído',
            ],
            'logoStatuses' => [
                'pending' => 'Pendente',
                'in_progress' => 'Em Andamento',
                'awaiting_review' => 'Aguardando Avaliação',
                'rejected' => 'Reprovado',
                'completed' => 'Concluído',
            ],
            'priorities' => [
                'low' => 'Baixa',
                'medium' => 'Média',
                'high' => 'Alta',
                'urgent' => 'Urgente',
            ],
        ]);
    }

    /**
     * Assign a collaborator to a service
     */
    public function assignCollaborator(Request $request, Service $service)
    {
        $request->validate([
            'collaborator_id' => 'required|exists:users,id',
        ]);

        $service->update([
            'collaborator_id' => $request->collaborator_id,
            'status' => 'in_progress',
        ]);

        $service->logoDetails()->update([
            'status' => 'in_progress',
        ]);

        return redirect()->back()
            ->with('success', 'Designer atribuído com sucesso!');
    }

    /**
     * Update the specified service
     */
    public function update(Request $request, Service $service)
    {
        $request->validate([
            'status' => 'required|in:pending,in_progress,completed',
            'collaborator_id' => 'nullable|exists:users,id',
        ]);

        // If collaborator is being assigned and status is still pending, change to in_progress
        if ($request->collaborator_id && $service->status === 'pending') {
            $request->merge(['status' => 'in_progress']);
            $service->logoDetails()->update(['status' => 'in_progress']);
        }

        $service->update($request->validated());

        // If service is marked as completed, update logo details too
        if ($request->status === 'completed') {
            $service->logoDetails()->update(['status' => 'completed']);
            $service->update(['completed_at' => now()]);
        }

        return redirect()->back()
            ->with('success', 'Serviço atualizado com sucesso!');
    }

    /**
     * Vincular um serviço 'waiting_payment' a uma fatura 50/50 paga
     * 
     * POST /admin/services/{service}/attach-invoice
     */
    public function attachInvoice(Request $request, Service $service)
    {
        try {
            // Validações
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

            $request->validate([
                'invoice_id' => 'required|exists:invoices,id',
            ]);

            $invoice = \App\Models\Invoice::findOrFail($request->invoice_id);

            // Valida fatura
            if ($invoice->type !== '50/50') {
                return response()->json([
                    'success' => false,
                    'message' => 'Fatura deve ser do tipo 50/50'
                ], 422);
            }

            if ($invoice->status !== 'paid' && !in_array($invoice->status, [\App\Enums\StatusEnum::INVOICE_PAID, 'paid'])) {
                return response()->json([
                    'success' => false,
                    'message' => 'Fatura deve estar paga'
                ], 422);
            }

            if ($invoice->service_id !== null) {
                return response()->json([
                    'success' => false,
                    'message' => 'Fatura já tem um serviço vinculado'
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
            $service->update([
                'invoice_id' => $invoice->id,
                'status' => 'pending', // Automático: waiting_payment → pending
            ]);

            $invoice->update([
                'service_id' => $service->id,
            ]);

            // Log activity
            $service->logActivity('service_attached_to_invoice', [
                'invoice_id' => $invoice->id,
                'old_status' => 'waiting_payment',
                'new_status' => 'pending',
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Serviço vinculado à fatura com sucesso! Status alterado para Pendente.'
            ], 200);
        } catch (\Exception $e) {
            \Log::error('ServiceController@attachInvoice error', [
                'service_id' => $service->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Erro ao vincular serviço: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Finalizar um serviço (status → completed)
     * Job CreateSecondInvoiceWhenServiceCompletedJob cria a fatura segunda após 30min
     * 
     * POST /admin/services/{service}/complete
     */
    public function complete(Request $request, Service $service)
    {
        try {
            // Validações
            if ($service->status === 'completed') {
                return response()->json([
                    'success' => false,
                    'message' => 'Serviço já foi finalizado'
                ], 422);
            }

            if ($service->status === 'canceled') {
                return response()->json([
                    'success' => false,
                    'message' => 'Serviço cancelado não pode ser finalizado'
                ], 422);
            }

            // Pode finalizar se: pending, accepted ou in_progress
            if (!in_array($service->status, ['pending', 'accepted', 'in_progress', 'waiting_payment'])) {
                return response()->json([
                    'success' => false,
                    'message' => 'Serviço não pode ser finalizado neste status'
                ], 422);
            }

            // Update status e completed_at
            $service->update([
                'status' => 'completed',
                'completed_at' => now(),
            ]);

            // Se tem logo details, atualiza também
            if ($service->logoDetails) {
                $service->logoDetails()->update(['status' => 'completed']);
            }

            // Log activity
            $service->logActivity('service_completed', [
                'completed_at' => now(),
                'has_invoice' => $service->invoice_id ? true : false,
            ]);

            $message = 'Serviço finalizado com sucesso!';
            
            // Se tem fatura 50/50 vinculada, informa que segunda será criada
            if ($service->invoice && $service->invoice->type === '50/50') {
                $message .= ' A segunda fatura 50/50 será criada em breve.';
            }

            return response()->json([
                'success' => true,
                'message' => $message
            ], 200);
        } catch (\Exception $e) {
            \Log::error('ServiceController@complete error', [
                'service_id' => $service->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Erro ao finalizar serviço: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Cancelar um serviço manualmente
     * 
     * POST /admin/services/{service}/cancel
     */
    public function cancel(Request $request, Service $service)
    {
        try {
            // Validações
            if ($service->status === 'completed') {
                return response()->json([
                    'success' => false,
                    'message' => 'Serviço finalizado não pode ser cancelado'
                ], 422);
            }

            if ($service->status === 'canceled') {
                return response()->json([
                    'success' => false,
                    'message' => 'Serviço já foi cancelado'
                ], 422);
            }

            // Se tem fatura vinculada, deve cancelar a fatura primeiro
            if ($service->invoice_id) {
                return response()->json([
                    'success' => false,
                    'message' => 'Serviço está vinculado à fatura. Cancele a fatura primeiro.'
                ], 422);
            }

            // Atualiza status
            $service->update([
                'status' => 'canceled',
            ]);

            // Se tem logo details, atualiza também
            if ($service->logoDetails) {
                $service->logoDetails()->update(['status' => 'canceled']);
            }

            // Log activity
            $service->logActivity('service_canceled_manually', [
                'old_status' => $service->getOriginal('status'),
                'canceled_by' => auth()->id(),
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Serviço cancelado com sucesso!'
            ], 200);
        } catch (\Exception $e) {
            \Log::error('ServiceController@cancel error', [
                'service_id' => $service->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Erro ao cancelar serviço: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Return a specific service in JSON format for AJAX requests
     */
    public function show(Service $service)
    {
        try {
            $service->load(['logoDetails', 'company', 'invoice']);
            
            // Get work_type from logoDetails if available
            $workType = null;
            $priority = 'Normal';
            
            // Use collect() to ensure logoDetails is always a collection
            $logoDetailsCollection = collect($service->logoDetails);
            if ($logoDetailsCollection->isNotEmpty()) {
                $workType = $logoDetailsCollection->first()->type ?? null;
                $priority = $logoDetailsCollection->first()->priority ?? 'Normal';
            }
            
            return response()->json([
                'id' => $service->id,
                'company_id' => $service->company_id,
                'status' => $service->status,
                'type' => $service->type,
                'work_type' => $workType,
                'priority' => $priority,
                'created_at' => $service->created_at,
                'invoice_id' => $service->invoice_id,
                'company' => $service->company,
                'invoice' => $service->invoice,
                'logoDetails' => $service->logoDetails,
            ]);
        } catch (\Exception $e) {
            \Log::error('ServiceController@show error', [
                'service_id' => $service->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'error' => 'Erro ao buscar serviço: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Return services in JSON format for AJAX requests
     */
    public function jsonList(Request $request)
    {
        try {
            $companyId = $request->input('company_id');
            $status = $request->input('status');

            $query = Service::query();

            // Filter by company if provided
            if ($companyId) {
                $query->where('company_id', $companyId);
            }

            // Filter by status if provided
            if ($status) {
                $query->where('status', $status);
            }

            // Filter: serviços sem fatura vinculada (para usar em faturas 50/50)
            // Serviço só pode estar vinculado a UMA fatura
            $query->where(function ($q) {
                $q->whereNull('invoice_id')
                  ->orWhere('invoice_id', 0);
            });

            $services = $query->select([
                'id',
                'company_id',
                'status',
                'type',
                'created_at',
                'invoice_id'
            ])
            ->with('logoDetails:id,service_id,priority,type')
            ->orderByDesc('created_at')
            ->get()
            ->map(function ($service) {
                $logoType = '';
                $priority = $service->logoDetails?->priority ?? 'Normal';
                
                // Se for logo, pegar o tipo específico (development, vectorization)
                if ($service->type === 'logo' && $service->logoDetails) {
                    $logoType = $service->logoDetails->type;
                }
                
                return [
                    'id' => $service->id,
                    'company_id' => $service->company_id,
                    'status' => $service->status,
                    'type' => $service->type,
                    'priority' => $priority,
                    'work_type' => $logoType, // tipo específico para logos
                    'created_at' => $service->created_at,
                ];
            });

            return response()->json($services);
        } catch (\Exception $e) {
            \Log::error('ServiceController@jsonList error', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'error' => 'Erro ao buscar serviços: ' . $e->getMessage()
            ], 500);
        }
    }
}
