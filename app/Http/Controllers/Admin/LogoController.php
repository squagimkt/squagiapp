<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Service;
use App\Models\ServiceLogo;
use App\Models\CompanyLogo;
use App\Models\Company;
use App\Models\User;
use App\Http\Requests\StoreServiceLogoRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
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
                'waiting_payment' => (clone $statsQuery)->where('status', 'waiting_payment')->count(),
                'in_progress' => (clone $statsQuery)->where('status', 'in_progress')->count(),
                'awaiting_review' => (clone $statsQuery)->where('status', 'awaiting_review')->count(),
                'rejected' => (clone $statsQuery)->where('status', 'rejected')->count(),
                'completed' => (clone $statsQuery)->where('status', 'completed')->count(),
                'canceled' => (clone $statsQuery)->where('status', 'canceled')->count(),
            ];

            // Ordenar por status (ordem customizada) e depois por prioridade
            // Ordem de status: rejected → pending → in_progress → awaiting_review → waiting_payment → completed → canceled
            // Ordem de prioridade: urgent → high → medium → low
            $query->orderByRaw("
                CASE 
                    WHEN status = 'rejected' THEN 1
                    WHEN status = 'pending' THEN 2
                    WHEN status = 'in_progress' THEN 3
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
            ");

            // Paginate results
            $logos = $query->paginate($perPage);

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
            // Determine service status from request (pending or waiting_payment)
            $serviceStatus = $request->input('service_status', 'pending');
            if (!in_array($serviceStatus, ['pending', 'waiting_payment'])) {
                $serviceStatus = 'pending';
            }

            // Create service with the specified status
            $service = Service::create([
                'company_id' => $request->company_id,
                'user_id' => auth()->id(),
                'collaborator_id' => null,
                'type' => 'logo',
                'status' => $serviceStatus,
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
                'status' => $request->input('service_status', 'pending'),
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

            // Calcular e atualizar termo (prazo)
            $service->update([
                'term' => $service->calculateTerm(),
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
     * Display the specified logo request
     */
    public function show(Service $service)
    {
        try {
            // Load relationships
            $service->load([
                'company.colors',
                'company.fonts',
                'company.socials',
                'company.site',
                'company.logo',
                'company.logotipos',
                'collaborator',
                'creator',
                'logoDetails',
                'workSessions',
                'comments.user'
            ]);

            // Get logo details from service_logos table
            $logoDetails = $service->logoDetails;

            // Merge logo details into service
            if ($logoDetails) {
                $service->logo_elements = $logoDetails->logo_elements;
                $service->products_description = $logoDetails->products_description;
                $service->long_term_goals = $logoDetails->long_term_goals;
                $service->logo_reason = $logoDetails->logo_reason;
                $service->desired_feelings = $logoDetails->desired_feelings;
                $service->main_competitors = $logoDetails->main_competitors;
                $service->competitors_differentials = $logoDetails->competitors_differentials;
                $service->target_audience = $logoDetails->target_audience;
                $service->preferred_style = $logoDetails->preferred_style;
                $service->preferred_colors = $logoDetails->preferred_colors;
                $service->colors_to_avoid = $logoDetails->colors_to_avoid;
                $service->inspiring_logos = $logoDetails->inspiring_logos;
                $service->inspiring_logos_observations = $logoDetails->inspiring_logos_observations;
                $service->typography_style = $logoDetails->typography_style;
                $service->reference_file_path = $logoDetails->reference_file_path;
                $service->logo_type = $logoDetails->type;
                $service->logo_status = $logoDetails->status;
                $service->priority = $logoDetails->priority;
                // Adicionar campos de entrega
                $service->colored = $logoDetails->colored;
                $service->white = $logoDetails->white;
                $service->black_white = $logoDetails->black_white;
                $service->favicon = $logoDetails->favicon;
                $service->brand_identity = $logoDetails->brand_identity;
                $service->vectorized = $logoDetails->vectorized;
                $service->logo_file = $logoDetails->logo_file;

                // Get designer completion info from latest work session
                $lastSession = $logoDetails->getLastWorkSession();
                $service->designer_completed_at = $lastSession ? $lastSession->completed_at : null;
                $service->hours_worked = $logoDetails->calculateTotalHoursWorked();
            } else {
                $service->designer_completed_at = null;
                $service->hours_worked = null;
            }

            return Inertia::render('admin/logos/Show', [
                'service' => $service,
                'designers' => User::where('role', 'designer')
                    ->select('id', 'first_name', 'last_name', 'email')
                    ->orderBy('first_name')
                    ->orderBy('last_name')
                    ->get()
                    ->map(function ($user) {
                        return [
                            'id' => $user->id,
                            'name' => $user->first_name . ' ' . $user->last_name,
                            'email' => $user->email,
                        ];
                    }),
                'statusLabels' => [
                    'pending' => 'Pendente',
                    'in_progress' => 'Em Andamento',
                    'awaiting_review' => 'Aguardando Avaliação',
                    'rejected' => 'Reprovado',
                    'completed' => 'Concluído',
                ],
                'priorityLabels' => [
                    'low' => 'Baixa',
                    'medium' => 'Média',
                    'high' => 'Alta',
                    'urgent' => 'Urgente',
                ],
                'logoStatuses' => [
                    'pending' => 'Pendente',
                    'in_progress' => 'Em Andamento',
                    'awaiting_review' => 'Aguardando Avaliação',
                    'rejected' => 'Reprovado',
                    'completed' => 'Concluído',
                ],
            ]);
        } catch (\Throwable $exception) {
            \Log::error('LogoController@show - Error', [
                'message' => $exception->getMessage(),
                'file' => $exception->getFile(),
                'line' => $exception->getLine(),
            ]);
            throw $exception;
        }
    }

    /**
     * Show the form for editing the specified logo request
     */
    public function edit(Service $service)
    {
        $service->load(['company', 'collaborator', 'logoDetails']);
        
        // Ensure logoDetails exists
        if (!$service->logoDetails) {
            $service->logoDetails = ServiceLogo::create([
                'service_id' => $service->id,
                'type' => 'development',
                'status' => $service->status,
                'priority' => $service->priority ?? 'medium',
            ]);
        }
        
        $companies = Company::select('id', 'name')->orderBy('name')->get();
        $collaborators = User::whereIn('role', array_merge(['admin'], User::COLLABORATOR_ROLES))
            ->selectRaw("id, CONCAT(first_name, ' ', last_name) as name")
            ->orderBy('first_name')
            ->get();

        // Get reference files from logoDetails
        $referenceFiles = [];
        if ($service->logoDetails && $service->logoDetails->reference_file_path) {
            $paths = is_array($service->logoDetails->reference_file_path) 
                ? $service->logoDetails->reference_file_path 
                : json_decode($service->logoDetails->reference_file_path, true);
            
            if (is_array($paths)) {
                foreach ($paths as $path) {
                    $referenceFiles[] = [
                        'path' => $path,
                        'name' => basename($path),
                        'url' => '/storage/' . trim($path, '/'),
                    ];
                }
            } elseif (is_string($paths)) {
                $referenceFiles[] = [
                    'path' => $paths,
                    'name' => basename($paths),
                    'url' => '/storage/' . trim($paths, '/'),
                ];
            }
        }

        // Convert to array to ensure relationships are included
        $serviceData = $service->toArray();
        if ($service->logoDetails) {
            $serviceData['logoDetails'] = $service->logoDetails->toArray();
            // Include priority from logoDetails
            $serviceData['priority'] = $service->logoDetails->priority ?? 'medium';
        }

        return Inertia::render('admin/logos/Edit', [
            'service' => $serviceData,
            'companies' => $companies,
            'collaborators' => $collaborators,
            'referenceFiles' => $referenceFiles,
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
        try {
            $request->validate([
                'status' => 'nullable|in:pending,in_progress,completed,canceled',
                'collaborator_id' => 'nullable|exists:users,id',
                'replace_company_logos' => 'nullable|boolean',
                // Briefing fields
                'type' => 'nullable|in:development,vectorization',
                'logo_elements' => 'nullable|string|max:1000',
                'products_description' => 'nullable|string|max:1000',
                'long_term_goals' => 'nullable|string|max:1000',
                'logo_reason' => 'nullable|string|max:1000',
                'desired_feelings' => 'nullable|string|max:1000',
                'main_competitors' => 'nullable|string|max:1000',
                'competitors_differentials' => 'nullable|string|max:1000',
                'target_audience' => 'nullable|string|max:1000',
                'preferred_style' => 'nullable|string|max:1000',
                'preferred_colors' => 'nullable|string|max:500',
                'colors_to_avoid' => 'nullable|string|max:500',
                'inspiring_logos' => 'nullable|string|max:1000',
                'inspiring_logos_observations' => 'nullable|string|max:1000',
                'typography_style' => 'nullable|string|max:500',
                'reference_file_path' => 'nullable|file|mimes:jpg,png,webp,jpeg,jpe,pdf,cdr,ai|max:512000',
            ]);

            // Get or create logo details
            $logoDetails = $service->logoDetails;
            if (!$logoDetails) {
                $logoDetails = ServiceLogo::create([
                    'service_id' => $service->id,
                    'type' => $request->input('type', 'development'),
                    'status' => $service->status,
                    'priority' => $service->priority ?? 'medium',
                ]);
            }

            // Update briefing fields
            $briefingData = [
                'type' => $request->input('type') ?? $logoDetails->type,
                'logo_elements' => $request->input('logo_elements') ?? $logoDetails->logo_elements,
                'products_description' => $request->input('products_description') ?? $logoDetails->products_description,
                'long_term_goals' => $request->input('long_term_goals') ?? $logoDetails->long_term_goals,
                'logo_reason' => $request->input('logo_reason') ?? $logoDetails->logo_reason,
                'desired_feelings' => $request->input('desired_feelings') ?? $logoDetails->desired_feelings,
                'main_competitors' => $request->input('main_competitors') ?? $logoDetails->main_competitors,
                'competitors_differentials' => $request->input('competitors_differentials') ?? $logoDetails->competitors_differentials,
                'target_audience' => $request->input('target_audience') ?? $logoDetails->target_audience,
                'preferred_style' => $request->input('preferred_style') ?? $logoDetails->preferred_style,
                'preferred_colors' => $request->input('preferred_colors') ?? $logoDetails->preferred_colors,
                'colors_to_avoid' => $request->input('colors_to_avoid') ?? $logoDetails->colors_to_avoid,
                'inspiring_logos' => $request->input('inspiring_logos') ?? $logoDetails->inspiring_logos,
                'inspiring_logos_observations' => $request->input('inspiring_logos_observations') ?? $logoDetails->inspiring_logos_observations,
                'typography_style' => $request->input('typography_style') ?? $logoDetails->typography_style,
            ];

            // Handle reference file upload (for both vectorization and development)
            if ($request->hasFile('reference_file_path')) {
                // Get existing reference files
                $existingFiles = [];
                if ($logoDetails->reference_file_path) {
                    $existing = is_array($logoDetails->reference_file_path) 
                        ? $logoDetails->reference_file_path 
                        : json_decode($logoDetails->reference_file_path, true);
                    $existingFiles = is_array($existing) ? $existing : [];
                }

                // Process new files
                $files = $request->file('reference_file_path');
                $files = is_array($files) ? $files : [$files];

                foreach ($files as $file) {
                    $path = $file->store("logos/service_{$service->id}", 'public');
                    $existingFiles[] = $path;
                }

                // Store as JSON array
                $briefingData['reference_file_path'] = json_encode($existingFiles);
            }

            // Update logo details
            $logoDetails->update($briefingData);

            // Handle cancellation
            if ($request->status === 'canceled') {
                $service->update(['status' => 'canceled']);
                $logoDetails->update(['status' => 'canceled']);
                
                return redirect('/admin/logos')
                    ->with('success', 'Solicitação cancelada com sucesso!');
            }

            // If collaborator is being assigned
            if ($request->collaborator_id) {
                $service->update([
                    'collaborator_id' => $request->collaborator_id,
                    'status' => 'in_progress',
                ]);
                $service->logoDetails()->update(['status' => 'in_progress']);
            }

            // Update service status if provided (and not already handled by collaborator assignment)
            if ($request->status && $request->status !== $service->status && !$request->collaborator_id) {
                $service->update(['status' => $request->status]);
            }

            // If service is marked as completed, update logo details too
            if ($request->status === 'completed') {
                // Update logo details status and save replace_company_logos preference
                $service->logoDetails()->update([
                    'status' => 'completed',
                    'replace_company_logos' => $request->boolean('replace_company_logos'),
                ]);
                $service->update(['completed_at' => now()]);

                // Handle 50/50 invoice child creation
                if ($service->invoice_id) {
                    $invoice = $service->invoice;
                    if ($invoice) {
                        $childInvoice = $invoice->createChildInvoiceIfNeeded();
                        if ($childInvoice) {
                            \Log::info('Child invoice created for service', [
                                'service_id' => $service->id,
                                'parent_invoice_id' => $invoice->id,
                                'child_invoice_id' => $childInvoice->id,
                            ]);
                        }
                    }
                }

                // If replace_company_logos is true, delete old files and copy new ones to company_logotipos
                if ($request->boolean('replace_company_logos')) {
                    $logoDetails = $service->logoDetails;
                    
                    if ($logoDetails) {
                        // Get or create company logo record
                        $companyLogo = CompanyLogo::firstOrCreate(
                            ['company_id' => $service->company_id],
                            ['company_id' => $service->company_id]
                        );

                        // Base path for company logos in storage
                        $companyLogoPath = "logos/company_{$service->company_id}";
                        
                        // Ensure the directory exists
                        if (!Storage::disk('public')->exists($companyLogoPath)) {
                            Storage::disk('public')->makeDirectory($companyLogoPath);
                        }

                        // Map of service_logos fields to company_logotipos fields
                        $fileFields = [
                            'favicon' => 'favicon',
                            'colored' => 'colored',
                            'white' => 'white',
                            'black_white' => 'black_white',
                            'brand_identity' => 'brand_identity',
                            'vectorized' => 'vectorized',
                            'logo_file' => 'logo_file',
                        ];

                        // First, delete old company logo files before replacing
                        $totalFilesDeleted = 0;
                        foreach ($fileFields as $serviceField => $companyField) {
                            if (!empty($companyLogo->{$companyField})) {
                                $oldPath = $companyLogo->{$companyField};
                                if (Storage::disk('public')->exists($oldPath)) {
                                    Storage::disk('public')->delete($oldPath);
                                    $totalFilesDeleted++;
                                    \Log::info("Old company logo file deleted for {$companyField}", [
                                        'company_id' => $service->company_id,
                                        'deleted_path' => $oldPath,
                                    ]);
                                }
                            }
                        }

                        // Copy files and update paths
                        $updateData = [];
                        $copiedFiles = [];

                        foreach ($fileFields as $serviceField => $companyField) {
                            if (!empty($logoDetails->{$serviceField})) {
                                $sourcePath = $logoDetails->{$serviceField};
                                
                                // Check if source file exists
                                if (Storage::disk('public')->exists($sourcePath)) {
                                    // Get filename from source path
                                    $fileName = basename($sourcePath);
                                    $destPath = "{$companyLogoPath}/{$fileName}";
                                    
                                    // Copy file to company logos directory
                                    Storage::disk('public')->copy($sourcePath, $destPath);
                                    
                                    // Update with new path
                                    $updateData[$companyField] = $destPath;
                                    $copiedFiles[$serviceField] = $destPath;
                                    
                                    \Log::info("File copied for {$serviceField}", [
                                        'from' => $sourcePath,
                                        'to' => $destPath,
                                        'exists' => true,
                                    ]);
                                } else {
                                    // File doesn't exist, just use the path as is
                                    $updateData[$companyField] = $logoDetails->{$serviceField};
                                    \Log::warning("Source file not found", [
                                        'field' => $serviceField,
                                        'path' => $sourcePath,
                                    ]);
                                }
                            }
                        }

                        // Update company logo with new file paths
                        if (!empty($updateData)) {
                            $companyLogo->update($updateData);
                            \Log::info('Company logo files replaced successfully', [
                                'service_id' => $service->id,
                                'company_id' => $service->company_id,
                                'files_deleted' => $totalFilesDeleted,
                                'files_copied' => $copiedFiles,
                            ]);
                        }
                    }
                }

                // Log the approval action
                \Log::info('Logo service approved', [
                    'service_id' => $service->id,
                    'company_id' => $service->company_id,
                    'replace_company_logos' => $request->boolean('replace_company_logos'),
                    'completed_at' => $service->completed_at,
                ]);
            }

            // Return JSON for AJAX requests, redirect for normal requests
            if ($request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Solicitação de logo atualizada com sucesso!',
                ]);
            }

            return redirect()->back()
                ->with('success', 'Solicitação de logo atualizada com sucesso!');
        } catch (\Throwable $exception) {
            \Log::error('LogoController@update - Error', [
                'message' => $exception->getMessage(),
                'file' => $exception->getFile(),
                'line' => $exception->getLine(),
                'trace' => $exception->getTraceAsString(),
            ]);

            // Return JSON for AJAX requests, redirect for normal requests
            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Erro ao atualizar solicitação: ' . $exception->getMessage(),
                ], 422);
            }

            return redirect()->back()
                ->with('error', 'Erro ao atualizar solicitação: ' . $exception->getMessage());
        }
    }

    /**
     * Remove a specific reference file from a logo request
     */
    public function removeReferenceFile(Request $request, Service $service)
    {
        try {
            $request->validate([
                'file_path' => 'required|string',
            ]);

            $logoDetails = $service->logoDetails;
            if (!$logoDetails) {
                return response()->json(['error' => 'Logo details not found'], 404);
            }

            // Get existing reference files
            $files = [];
            if ($logoDetails->reference_file_path) {
                $existing = is_array($logoDetails->reference_file_path) 
                    ? $logoDetails->reference_file_path 
                    : json_decode($logoDetails->reference_file_path, true);
                $files = is_array($existing) ? $existing : [];
            }

            // Remove the file from array
            $filePath = $request->file_path;
            $files = array_filter($files, fn($f) => $f !== $filePath);
            $files = array_values($files); // Re-index array

            // Delete from storage
            if (Storage::disk('public')->exists($filePath)) {
                Storage::disk('public')->delete($filePath);
            }

            // Update or clear reference_file_path
            if (count($files) > 0) {
                $logoDetails->update(['reference_file_path' => json_encode($files)]);
            } else {
                $logoDetails->update(['reference_file_path' => null]);
            }

            return response()->json([
                'success' => true,
                'message' => 'Arquivo removido com sucesso',
            ]);
        } catch (\Throwable $exception) {
            \Log::error('LogoController@removeReferenceFile - Error', [
                'message' => $exception->getMessage(),
                'file' => $exception->getFile(),
                'line' => $exception->getLine(),
            ]);

            return response()->json([
                'error' => 'Erro ao remover arquivo: ' . $exception->getMessage(),
            ], 500);
        }
    }

    /**
     * Reject a service with comment (text or audio)
     */
    public function reject(Request $request, Service $service)
    {
        try {
            // Validate - either comment_text or audio_file, but not both
            $request->validate([
                'comment_text' => 'nullable|string|max:5000',
                'audio_file' => 'nullable|file|mimes:webm,mp3,wav,m4a|max:10240', // 10MB max
            ]);

            // Check that at least one is provided
            if (!$request->comment_text && !$request->file('audio_file')) {
                return redirect()->back()
                    ->with('error', 'Envie um comentário em texto ou um áudio.');
            }

            // Check that NOT both are provided
            if ($request->comment_text && $request->file('audio_file')) {
                return redirect()->back()
                    ->with('error', 'Envie apenas texto OR áudio, não ambos.');
            }

            $audioPath = null;

            // Handle audio upload
            if ($request->file('audio_file')) {
                $audioFile = $request->file('audio_file');
                $audioPath = $audioFile->store("services/{$service->id}/comments", 'public');
            }

            // Create comment
            \App\Models\ServiceComment::create([
                'service_id' => $service->id,
                'user_id' => auth()->id(),
                'comment_text' => $request->comment_text,
                'audio_path' => $audioPath,
            ]);

            // Update service status to rejected
            $service->update(['logo_status' => 'rejected']);
            $service->logoDetails()->update(['status' => 'rejected']);

            return redirect()->back()
                ->with('success', 'Serviço rejeitado com novo comentário enviado!');
        } catch (\Throwable $exception) {
            \Log::error('LogoController@reject - Error', [
                'message' => $exception->getMessage(),
                'file' => $exception->getFile(),
                'line' => $exception->getLine(),
                'trace' => $exception->getTraceAsString(),
            ]);
            return redirect()->back()
                ->with('error', 'Erro ao rejeitar serviço. Tente novamente.');
        }
    }
}
