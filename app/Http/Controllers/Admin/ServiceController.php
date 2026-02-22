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
    /**
     * Display a listing of services (logos)
     */
    public function index(Request $request)
    {
        \Log::info('ServiceController@index - Starting', [
            'url' => $request->url(),
            'method' => $request->method(),
        ]);

        $request->validate([
            'q' => 'nullable|string|max:255',
            'status' => 'nullable|string|max:255',
            'priority' => 'nullable|string|in:low,medium,high,urgent',
            'type' => 'nullable|string|in:logo,art',
            'company_id' => 'nullable|exists:companies,id',
            'dateStart' => 'nullable|date',
            'dateEnd' => 'nullable|date',
            'perPage' => 'nullable|integer|in:0,10,25,50,100,1000'
        ]);

        // Define data padrão baseada em São Paulo (3 meses)
        $today = now('America/Sao_Paulo');
        $defaultStart = $today->copy()->subMonth()->startOfMonth()->format('Y-m-d');
        $defaultEnd = $today->copy()->addMonth()->endOfMonth()->format('Y-m-d');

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
            'priority' => $request->input('priority'),
            'type' => $request->input('type', 'logo'),
            'company_id' => $request->input('company_id'),
            'dateStart' => $dateStart,
            'dateEnd' => $dateEnd,
            'perPage' => (int) $request->input('perPage', 25)
        ];

        // Query service_logos (não services)
        $query = \App\Models\ServiceLogo::with([
            'service.company',
            'service.collaborator',
            'service.creator'
        ])
        ->whereHas('service', function ($subQuery) {
            $subQuery->where('type', 'logo');
        });

        // Apply filters
        if ($filters['q']) {
            $q = trim($filters['q']);
            if (!empty($q)) {
                $query->where(function ($where) use ($q) {
                    $where->where('service_logos.id', 'like', "%{$q}%")
                        ->orWhereHas('service', function ($sub) use ($q) {
                            $sub->where('id', 'like', "%{$q}%");
                        })
                        ->orWhereHas('service.company', function ($sub) use ($q) {
                            $sub->where('name', 'like', "%{$q}%");
                        })
                        ->orWhereHas('service.collaborator', function ($sub) use ($q) {
                            $sub->where('name', 'like', "%{$q}%");
                        });
                });
            }
        }

        if ($filters['status']) {
            $query->where('status', $filters['status']);
        }

        if ($filters['priority']) {
            $query->where('priority', $filters['priority']);
        }

        if ($filters['company_id']) {
            $query->whereHas('service', function ($sub) use ($filters) {
                $sub->where('company_id', $filters['company_id']);
            });
        }

        // Date range filter on service_logos created_at
        $query->whereBetween('service_logos.created_at', [$dateStart . ' 00:00:00', $dateEnd . ' 23:59:59']);

        // Clone query before pagination to get complete statistics
        $statsQuery = clone $query;
        $statistics = [
            'total' => $statsQuery->count(),
            'pending' => (clone $statsQuery)->where('status', 'pending')->count(),
            'in_progress' => (clone $statsQuery)->where('status', 'in_progress')->count(),
            'awaiting_review' => (clone $statsQuery)->where('status', 'awaiting_review')->count(),
            'rejected' => (clone $statsQuery)->where('status', 'rejected')->count(),
            'completed' => (clone $statsQuery)->where('status', 'completed')->count(),
        ];

        $serviceLogos = $query->orderByDesc('service_logos.created_at')->paginate($filters['perPage']);

        $companies = Company::select('id', 'name')->orderBy('name')->get();

        \Log::info('ServiceController@index - About to render', [
            'service_logos_count' => $serviceLogos->count(),
            'companies_count' => $companies->count(),
        ]);

        return Inertia::render('admin/services/index', [
            'services' => $serviceLogos,
            'filters' => $filters,
            'companies' => $companies,
            'statistics' => $statistics,
        ]);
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
        // Create service
        $service = Service::create([
            'company_id' => $request->company_id,
            'user_id' => auth()->id(),
            'collaborator_id' => null,
            'type' => 'logo',
            'status' => 'pending',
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

        return redirect()->route('admin.services.index')
            ->with('success', 'Solicitação de logo criada com sucesso!');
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
}
