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

class LogoController extends Controller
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

            \Log::info('LogoController@index', [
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
            $logos = $query->orderByDesc('service_logos.created_at')->paginate($perPage);

            $companies = Company::select('id', 'name')->orderBy('name')->get();

            return Inertia::render('admin/logos/Index', [
                'logos' => $logos,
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
            \Log::error('LogoController@index - Error', [
                'message' => $exception->getMessage(),
                'file' => $exception->getFile(),
                'line' => $exception->getLine(),
            ]);
            throw $exception;
        }
    }

    /**
     * Show the form for creating a new logo request
     */
    public function create()
    {
        $companies = Company::select('id', 'name')->orderBy('name')->get();

        return Inertia::render('admin/logos/Create', [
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
     * Store a newly created logo request in storage
     */
    public function store(StoreServiceLogoRequest $request)
    {
        try {
            // Create service
            $service = Service::create([
                'company_id' => $request->company_id,
                'user_id' => auth()->id(),
                'collaborator_id' => null,
                'type' => 'logo',
                'status' => 'pending',
                'credits_spent' => 0,
            ]);

            // Process and store uploaded files
            $filePaths = [];
            if ($request->hasFile('reference_files')) {
                foreach ($request->file('reference_files') as $file) {
                    // Store file in public/storage/logos/{service_id}/
                    $path = $file->store("logos/{$service->id}", 'public');
                    $filePaths[] = $path;
                }
            }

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
                'reference_file_path' => !empty($filePaths) ? json_encode($filePaths) : null,
            ]);

            // Always return JSON for AJAX/axios requests
            if ($request->expectsJson() || $request->isXmlHttpRequest()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Solicitação de logo criada com sucesso!',
                    'service_id' => $service->id,
                    'redirect_url' => '/admin/logos',
                ]);
            }

            return redirect()->route('admin.logos.index')
                ->with('success', 'Solicitação de logo criada com sucesso!');
        } catch (\Throwable $exception) {
            \Log::error('LogoController@store - Error', [
                'message' => $exception->getMessage(),
                'file' => $exception->getFile(),
                'line' => $exception->getLine(),
                'trace' => $exception->getTraceAsString(),
            ]);

            if ($request->expectsJson() || $request->isXmlHttpRequest()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Erro ao criar solicitação: ' . $exception->getMessage(),
                ], 500);
            }

            throw $exception;
        }
    }

    /**
     * Show the form for editing the specified logo request
     */
    public function edit(Service $service)
    {
        $service->load(['company', 'collaborator', 'logoDetails']);
        $companies = Company::select('id', 'name')->orderBy('name')->get();
        $collaborators = User::where('role', '!=', 'user')
            ->select('id', 'name')
            ->orderBy('name')
            ->get();

        return Inertia::render('admin/logos/Edit', [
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
     * Assign a designer to a logo request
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
     * Update the specified logo request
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
            ->with('success', 'Solicitação de logo atualizada com sucesso!');
    }
}
