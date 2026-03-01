<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Service;
use App\Models\ServiceArt;
use App\Models\ServiceArtModel;
use App\Models\Company;
use App\Models\User;
use App\Services\StorageManager;
use App\Services\ColabPaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;

class ServiceArtController extends Controller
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

            \Log::info('ServiceArtController@index', [
                'q' => $q,
                'status' => $status,
                'priority' => $priority,
                'perPage' => $perPage,
            ]);

            // Define data padrão baseada em São Paulo (3 meses)
            $today = now('America/Sao_Paulo');
            $dateStart = $today->copy()->subMonth()->startOfMonth()->format('Y-m-d');
            $dateEnd = $today->copy()->addMonth()->endOfMonth()->format('Y-m-d');

            // Query service_arts
            $query = ServiceArt::with([
                'service.company',
                'service.collaborator',
                'service.creator'
            ])
            ->whereHas('service', function ($subQuery) {
                $subQuery->where('type', 'art');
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
                    ->orWhere('service_arts.id', 'like', "%{$q}%")
                    ->orWhere('title', 'like', "%{$q}%");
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

            // Date range filter - desabilitado temporariamente para teste
            // $query->whereBetween('service_arts.created_at', [$dateStart . ' 00:00:00', $dateEnd . ' 23:59:59']);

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

            // Ordenar por status e depois por prioridade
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
                service_arts.created_at DESC
            ");

            // Paginate results
            $arts = $query->paginate($perPage);

            $companies = Company::select('id', 'name')->orderBy('name')->get();

            return Inertia::render('admin/arts/Index', [
                'arts' => $arts,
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
            \Log::error('ServiceArtController@index - Error', [
                'message' => $exception->getMessage(),
                'file' => $exception->getFile(),
                'line' => $exception->getLine(),
            ]);
            throw $exception;
        }
    }

    /**
     * Show the form for creating a new art request
     */
    public function create()
    {
        $companies = Company::select('id', 'name')->orderBy('name')->get();
        $serviceArtModels = ServiceArtModel::select('id', 'title', 'unit', 'width', 'height')->orderBy('title')->get();

        return Inertia::render('admin/arts/Create', [
            'companies' => $companies,
            'service_art_models' => $serviceArtModels,
            'priorities' => [
                'low' => 'Baixa',
                'medium' => 'Média',
                'high' => 'Alta',
                'urgent' => 'Urgente',
            ],
            'types' => [
                'feed' => 'Feed',
                'story' => 'Story',
                'feed_story' => 'Feed e Story',
                'custom' => 'Customizado',
            ],
            'units' => [
                'pixels' => 'Pixels',
                'inches' => 'Polegadas',
                'millimeters' => 'Milímetros',
                'centimeters' => 'Centímetros',
                'meters' => 'Metros',
            ],
        ]);
    }

    /**
     * Store a newly created art request in storage
     */
    public function store(Request $request)
    {
        try {
            $storageManager = new StorageManager();

            // Validação condicional baseada no tipo de arte
            $validator = \Validator::make($request->all(), [
                'company_id' => 'required|exists:companies,id',
                'title' => 'required|string|max:255',
                'type' => 'required|in:feed,story,feed_story,custom',
                'priority' => 'nullable|in:low,medium,high,urgent',
                'description' => 'nullable|string|max:5000',
                'feed_description' => 'nullable|string|max:5000',
                'description_type' => 'nullable|in:text,audio',
                'reference_files' => 'nullable|array',
                'status' => 'nullable|in:pending,waiting_payment',
            ]);

            // Adicionar validações condicionais para 'custom'
            $validator->sometimes('unit', 'required|in:pixels,inches,millimeters,centimeters,meters', function ($input) {
                return $input->type === 'custom';
            });

            $validator->sometimes('width', 'required|numeric|min:1', function ($input) {
                return $input->type === 'custom';
            });

            $validator->sometimes('height', 'required|numeric|min:1', function ($input) {
                return $input->type === 'custom';
            });

            $validator->sometimes('art_quantity', 'required|integer|min:1', function ($input) {
                return $input->type === 'custom';
            });

            $validator->sometimes('printing_type', 'required|string', function ($input) {
                return $input->type === 'custom' && $input->for_graphic_printing;
            });

            if ($validator->fails()) {
                return back()->withErrors($validator->errors())->withInput();
            }

            // Determine service status from request (pending or waiting_payment)
            $serviceStatus = $request->input('status', 'pending');
            if (!in_array($serviceStatus, ['pending', 'waiting_payment'])) {
                $serviceStatus = 'pending';
            }

            // Calculate term as D+2 (2 days from now)
            $termDate = now('America/Sao_Paulo')->addDays(2);

            // Create service with the specified status and term
            $service = Service::create([
                'company_id' => $request->company_id,
                'user_id' => auth()->id(),
                'collaborator_id' => null,
                'type' => 'art',
                'status' => $serviceStatus,
                'term' => $termDate,
                'credits_spent' => 0,
            ]);

            // Process and store uploaded reference files in service/[ID]/reference/
            $referenceFilePaths = [];
            if ($request->hasFile('reference_files')) {
                $files = $request->file('reference_files');
                if (!is_array($files)) {
                    $files = [$files];
                }
                
                foreach ($files as $file) {
                    $path = $storageManager->storeReferenceFile($file, $service->id);
                    if ($path) {
                        $referenceFilePaths[] = $path;
                    }
                }
            }
            
            // Serialize reference files as JSON
            $referenceFileJson = !empty($referenceFilePaths) ? json_encode($referenceFilePaths) : null;

            // Process audio file for description
            $audioFilePath = null;
            if ($request->hasFile('description_audio')) {
                try {
                    $file = $request->file('description_audio');
                    // Salvar áudio em pasta separada com nome específico
                    $audioFilePath = $file->store("service/{$service->id}/descriptions", 'public');
                    \Log::info('Audio file saved', ['path' => $audioFilePath]);
                } catch (\Exception $e) {
                    \Log::error('Error saving audio file', [
                        'error' => $e->getMessage(),
                        'file' => $e->getFile(),
                        'line' => $e->getLine(),
                    ]);
                }
            }

            // Process template file (gráfica)
            $templateFilePath = null;
            if ($request->hasFile('template_file')) {
                $file = $request->file('template_file');
                $templateFilePath = $file->store("service/{$service->id}/templates", 'public');
            }

            // Create art details
            $artData = [
                'service_id' => $service->id,
                'title' => $request->title,
                'type' => $request->type,
                'description' => $request->description,
                'description_feed' => $request->feed_description,
                'description_type' => $request->description_type ?? 'text',
                'status' => $serviceStatus,
                'priority' => $request->priority ?? 'medium',
                'reference_file' => $referenceFileJson,
                'audio_file' => $audioFilePath, // Caminho do arquivo de áudio
                'unit' => null, // Padrão: null (apenas para custom)
                'width' => null, // Padrão: null (apenas para custom)
                'height' => null, // Padrão: null (apenas para custom)
                'for_graphic_printing' => false, // Padrão: false
                'art_quantity' => null, // Padrão: null (apenas para custom)
                'printing_type' => null, // Padrão: null (apenas para custom e com_graphic_printing)
                'template_file' => null, // Padrão: null (apenas para custom)
            ];

            // Adicionar campos obrigatórios apenas para tipo 'custom'
            if ($request->type === 'custom') {
                $artData['unit'] = $request->unit;
                $artData['width'] = $request->width;
                $artData['height'] = $request->height;
                $artData['art_quantity'] = $request->art_quantity;
                $artData['for_graphic_printing'] = (bool) $request->for_graphic_printing;
                if ($request->for_graphic_printing) {
                    $artData['printing_type'] = $request->printing_type;
                }
                $artData['template_file'] = $templateFilePath;
            }

            ServiceArt::create($artData);

            // Calculate and update term (prazo)
            $service->update([
                'term' => $service->calculateTerm(),
            ]);

            return redirect('/admin/arts')
                ->with('success', 'Solicitação de arte criada com sucesso!');
        } catch (\Throwable $exception) {
            \Log::error('ServiceArtController@store - Error', [
                'message' => $exception->getMessage(),
                'file' => $exception->getFile(),
                'line' => $exception->getLine(),
                'trace' => $exception->getTraceAsString(),
            ]);

            throw $exception;
        }
    }

    /**
     * Display the specified art request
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
                'artDetails',
                'workSessions',
                'comments.user'
            ]);

            // Get art details from service_arts table
            $artDetails = $service->artDetails;

            // Load relationships on artDetails
            if ($artDetails) {
                $artDetails->load([
                    'service.company',
                    'service.collaborator',
                    'service.creator'
                ]);
                // Ensure service_id is included
                $artDetails->service_id = $service->id;
                
                // Add service with comments to artDetails
                $artDetails->service = $service;
            }

            // Merge art details into service
            if ($artDetails) {
                $service->art_title = $artDetails->title;
                $service->art_unit = $artDetails->unit;
                $service->art_width = $artDetails->width;
                $service->art_height = $artDetails->height;
                $service->art_description = $artDetails->description;
                $service->art_description_type = $artDetails->description_type;
                $service->art_type = $artDetails->type;
                $service->art_status = $artDetails->status;
                $service->priority = $artDetails->priority;
                $service->reference_file = $artDetails->reference_file;

                // Get designer completion info from latest work session
                $lastSession = $artDetails->getLastWorkSession();
                $service->designer_completed_at = $lastSession ? $lastSession->completed_at : null;
                $service->hours_worked = $artDetails->calculateTotalHoursWorked();
            } else {
                $service->designer_completed_at = null;
                $service->hours_worked = null;
            }

            // Load submitted art files (type_file = 'imag') for display
            $artFilesSubmitted = [];
            $projectFile = null; // File for download (type_file = 'file')
            
            if ($artDetails) {
                // Get image files (type_file = 'imag')
                $artFilesSubmitted = \App\Models\ServiceArtFile::where('service_art_id', $artDetails->id)
                    ->where('type_file', 'imag')
                    ->orderBy('created_at', 'desc')
                    ->get()
                    ->map(function($file) {
                        // Handle JSON array or single path
                        $filePaths = [];
                        try {
                            $decoded = json_decode($file->file, true);
                            if (is_array($decoded)) {
                                $filePaths = $decoded;
                            } else {
                                $filePaths = [$file->file];
                            }
                        } catch (\Exception $e) {
                            $filePaths = [$file->file];
                        }
                        
                        return [
                            'id' => $file->id,
                            'type' => $file->type,
                            'paths' => $filePaths,
                            'created_at' => $file->created_at,
                        ];
                    })
                    ->toArray();
                
                // Get project/design file (type_file = 'file') - most recent
                $designFile = \App\Models\ServiceArtFile::where('service_art_id', $artDetails->id)
                    ->where('type_file', 'file')
                    ->orderBy('created_at', 'desc')
                    ->first();
                
                if ($designFile) {
                    $projectFile = [
                        'id' => $designFile->id,
                        'path' => $designFile->file,
                        'created_at' => $designFile->created_at,
                        'filename' => basename($designFile->file),
                    ];
                }
            }

            return Inertia::render('admin/arts/Show', [
                'art' => $artDetails,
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
                'artFilesSubmitted' => $artFilesSubmitted,
                'projectFile' => $projectFile,
                'artStatuses' => [
                    'pending' => 'Pendente',
                    'in_progress' => 'Em Andamento',
                    'awaiting_review' => 'Aguardando Avaliação',
                    'rejected' => 'Reprovado',
                    'completed' => 'Concluído',
                ],
            ]);
        } catch (\Throwable $exception) {
            \Log::error('ServiceArtController@show - Error', [
                'message' => $exception->getMessage(),
                'file' => $exception->getFile(),
                'line' => $exception->getLine(),
            ]);
            throw $exception;
        }
    }

    /**
     * Show the form for editing the specified art request
     */
    public function edit(Service $service)
    {
        $service->load(['company', 'collaborator', 'artDetails']);
        
        // Ensure artDetails exists
        if (!$service->artDetails) {
            $service->artDetails = ServiceArt::create([
                'service_id' => $service->id,
                'title' => 'Sem Título',
                'type' => 'feed',
                'status' => $service->status,
                'priority' => $service->priority ?? 'medium',
            ]);
        }
        
        // Ensure service_id is set on artDetails
        $service->artDetails->service_id = $service->id;
        
        $companies = Company::select('id', 'name')->orderBy('name')->get();
        $collaborators = User::whereIn('role', array_merge(['admin'], User::COLLABORATOR_ROLES))
            ->selectRaw("id, CONCAT(first_name, ' ', last_name) as name")
            ->orderBy('first_name')
            ->get();

        // Prepare art data
        $artData = $service->artDetails ? $service->artDetails->toArray() : [];
        $artData['service_id'] = $service->id;
        $artData['service'] = $service->load(['company', 'collaborator', 'creator'])->toArray();

        return Inertia::render('admin/arts/Edit', [
            'art' => $artData,
            'companies' => $companies,
            'collaborators' => $collaborators,
            'statuses' => [
                'pending' => 'Pendente',
                'in_progress' => 'Em Andamento',
                'completed' => 'Concluído',
            ],
            'artStatuses' => [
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
            'types' => [
                'feed' => 'Feed',
                'story' => 'Story',
                'feed_story' => 'Feed e Story',
                'custom' => 'Customizado',
            ],
            'units' => [
                'pixels' => 'Pixels',
                'inches' => 'Polegadas',
                'millimeters' => 'Milímetros',
                'centimeters' => 'Centímetros',
                'meters' => 'Metros',
            ],
        ]);
    }

    /**
     * Update the specified art request
     */
    public function update(Request $request, Service $service)
    {
        try {
            \Log::info('ServiceArtController@update - Start', [
                'service_id' => $service->id,
                'request_data' => $request->all(),
                'status_requested' => $request->input('status'),
            ]);

            $request->validate([
                'status' => 'nullable|in:pending,in_progress,completed,canceled',
                'collaborator_id' => 'nullable|exists:users,id',
                'title' => 'nullable|string|max:255',
                'unit' => 'nullable|in:pixels,inches,millimeters,centimeters,meters',
                'width' => 'nullable|integer|min:1',
                'height' => 'nullable|integer|min:1',
                'description' => 'nullable|string|max:5000',
                'feed_description' => 'nullable|string|max:5000',
                'description_type' => 'nullable|in:text,audio',
                'type' => 'nullable|in:feed,story,feed_story,custom',
                'priority' => 'nullable|in:low,medium,high,urgent',
                'reference_file' => 'nullable|file|mimes:jpg,png,webp,jpeg,jpe,pdf,cdr,ai|max:512000',
            ]);

            \Log::info('ServiceArtController@update - Validation passed', [
                'service_id' => $service->id,
                'status' => $request->input('status'),
            ]);

            // Get or create art details
            $artDetails = $service->artDetails;
            if (!$artDetails) {
                $artDetails = ServiceArt::create([
                    'service_id' => $service->id,
                    'title' => 'Sem Título',
                    'type' => $request->input('type', 'feed'),
                    'status' => $service->status,
                    'priority' => $service->priority ?? 'medium',
                ]);
            }

            // Build update data with only the fields that were actually sent
            $updateData = [];
            
            // Add fields if they were explicitly sent
            if ($request->has('title')) $updateData['title'] = $request->input('title');
            if ($request->has('description')) $updateData['description'] = $request->input('description');
            if ($request->has('feed_description')) $updateData['description_feed'] = $request->input('feed_description');
            if ($request->has('description_type')) $updateData['description_type'] = $request->input('description_type');
            if ($request->has('priority')) $updateData['priority'] = $request->input('priority');
            if ($request->has('type')) $updateData['type'] = $request->input('type');

            // Handle type-specific fields
            if ($request->has('type')) {
                $newType = $request->input('type');
                if ($newType === 'custom') {
                    // Add custom fields only if type changed to custom
                    if ($request->has('unit')) $updateData['unit'] = $request->input('unit');
                    if ($request->has('width')) $updateData['width'] = $request->input('width');
                    if ($request->has('height')) $updateData['height'] = $request->input('height');
                    if ($request->has('art_quantity')) $updateData['art_quantity'] = $request->input('art_quantity');
                    if ($request->has('for_graphic_printing')) $updateData['for_graphic_printing'] = (bool) $request->input('for_graphic_printing');
                    if ($request->has('printing_type') && $updateData['for_graphic_printing'] ?? $artDetails->for_graphic_printing) {
                        $updateData['printing_type'] = $request->input('printing_type');
                    } else {
                        $updateData['printing_type'] = null;
                    }
                } else {
                    // Reset custom fields if changing away from custom
                    $updateData['unit'] = null;
                    $updateData['width'] = null;
                    $updateData['height'] = null;
                    $updateData['art_quantity'] = null;
                    $updateData['for_graphic_printing'] = false;
                    $updateData['printing_type'] = null;
                }
            } elseif ($request->has('unit') || $request->has('width') || $request->has('height') || 
                      $request->has('art_quantity') || $request->has('for_graphic_printing') || $request->has('printing_type')) {
                // Only update custom fields if current type is custom
                if (($request->input('type') ?? $artDetails->type) === 'custom') {
                    if ($request->has('unit')) $updateData['unit'] = $request->input('unit');
                    if ($request->has('width')) $updateData['width'] = $request->input('width');
                    if ($request->has('height')) $updateData['height'] = $request->input('height');
                    if ($request->has('art_quantity')) $updateData['art_quantity'] = $request->input('art_quantity');
                    if ($request->has('for_graphic_printing')) {
                        $updateData['for_graphic_printing'] = (bool) $request->input('for_graphic_printing');
                        if (!$updateData['for_graphic_printing']) {
                            $updateData['printing_type'] = null;
                        } elseif ($request->has('printing_type')) {
                            $updateData['printing_type'] = $request->input('printing_type');
                        }
                    }
                    if ($request->has('printing_type')) $updateData['printing_type'] = $request->input('printing_type');
                }
            }

            // Handle status update
            if ($request->input('status')) {
                $updateData['status'] = $request->input('status');
            }

            // Handle reference file uploads (only if files are provided or existing files changed)
            if ($request->hasFile('reference_files') || $request->has('existing_reference_files')) {
                // Start with existing files that should be kept
                $existingFiles = [];
                
                // If existing_reference_files is provided, it takes priority (from frontend)
                if ($request->has('existing_reference_files')) {
                    $existingFilesInput = $request->input('existing_reference_files');
                    
                    // Check if it's a JSON string (sent as string from Vue)
                    if (is_string($existingFilesInput)) {
                        try {
                            $decoded = json_decode($existingFilesInput, true);
                            if (is_array($decoded)) {
                                $existingFiles = array_values(array_filter($decoded, function($f) {
                                    return !empty($f) && is_string($f);
                                }));
                            }
                        } catch (\Throwable $e) {
                            $existingFiles = [];
                        }
                    } elseif (is_array($existingFilesInput)) {
                        // If it's already an array (fallback for compatibility)
                        $existingFiles = array_values(array_filter($existingFilesInput, function($f) {
                            return !empty($f) && is_string($f);
                        }));
                    }
                    
                    \Log::info('Reference files from frontend', [
                        'existing_files' => $existingFiles,
                        'count' => count($existingFiles),
                    ]);
                } else {
                    // Fallback: parse existing from database (backward compatibility)
                    try {
                        $parsed = json_decode($artDetails->reference_file, true);
                        $existingFiles = is_array($parsed) ? $parsed : [];
                    } catch (\Throwable $e) {
                        $existingFiles = [];
                    }
                }
                
                // Add new files if provided
                if ($request->hasFile('reference_files')) {
                    $files = $request->file('reference_files');
                    if (!is_array($files)) {
                        $files = [$files];
                    }
                    
                    \Log::info('New reference files being uploaded', [
                        'count' => count($files),
                    ]);
                    
                    foreach ($files as $file) {
                        $path = $file->store("service/{$service->id}/reference", 'public');
                        $existingFiles[] = $path;
                    }
                }
                
                // Limit to 10 files and serialize
                $existingFiles = array_values(array_slice($existingFiles, 0, 10));
                $finalJson = !empty($existingFiles) ? json_encode($existingFiles) : null;
                
                $updateData['reference_file'] = $finalJson;
                
                \Log::info('Reference files final state', [
                    'final_count' => count($existingFiles),
                    'final_files' => $existingFiles,
                ]);
            }

            // Handle audio file (only if audio is provided or clear_audio is requested)
            if ($request->hasFile('description_audio')) {
                try {
                    $file = $request->file('description_audio');
                    $audioFilePath = $file->store("service/{$service->id}/descriptions", 'public');
                    $updateData['audio_file'] = $audioFilePath;
                } catch (\Throwable $e) {
                    \Log::error('Error saving audio file in update', [
                        'error' => $e->getMessage(),
                    ]);
                }
            } elseif ($request->input('clear_audio')) {
                // Clear audio if explicitly requested
                $updateData['audio_file'] = null;
            }

            // Only update if there are changes
            if (!empty($updateData)) {
                $artDetails->update($updateData);
                \Log::info('ServiceArtController@update - Art details updated', [
                    'art_id' => $artDetails->id,
                    'service_id' => $artDetails->service_id,
                    'updated_fields' => array_keys($updateData),
                ]);
            }

            // If collaborator is being assigned
            if ($request->collaborator_id) {
                $service->update([
                    'collaborator_id' => $request->collaborator_id,
                    'status' => 'in_progress',
                ]);
            }

            // Handle status updates on Service model
            if ($request->input('status')) {
                \Log::info('ServiceArtController@update - Updating status', [
                    'service_id' => $service->id,
                    'new_status' => $request->input('status'),
                    'old_status' => $service->status,
                ]);
                $service->update(['status' => $request->input('status')]);
                \Log::info('ServiceArtController@update - Status updated on Service', [
                    'service_id' => $service->id,
                    'status_after_update' => $service->fresh()->status,
                ]);
            }

            // If service is marked as completed, handle additional logic
            if ($request->input('status') === 'completed') {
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

                // Log the approval action
                \Log::info('Art service approved', [
                    'service_id' => $service->id,
                    'company_id' => $service->company_id,
                    'completed_at' => $service->completed_at,
                ]);

                // Create collaborator payment if collaborator is assigned
                if ($service->collaborator_id) {
                    try {
                        $paymentService = new ColabPaymentService();
                        $artDetails = $service->artDetails;
                        $serviceType = 'art_' . ($artDetails->type ?? 'feed');
                        $payment = $paymentService->createPayment(
                            $service->collaborator_id,
                            $service->id,
                            $serviceType
                        );
                        
                        if ($payment) {
                            \Log::info('ColabPayment created for art service', [
                                'service_id' => $service->id,
                                'user_id' => $service->collaborator_id,
                                'payment_id' => $payment->id,
                                'service_type' => $serviceType,
                            ]);
                        }
                    } catch (\Throwable $e) {
                        \Log::error('Error creating colab payment for art', [
                            'service_id' => $service->id,
                            'user_id' => $service->collaborator_id,
                            'error' => $e->getMessage(),
                        ]);
                    }
                }
            }

            // Return redirect to show page with flash message
            return redirect()->to("/admin/arts/{$service->id}")
                ->with('success', 'Solicitação de arte atualizada com sucesso!');
        } catch (\Throwable $exception) {
            \Log::error('ServiceArtController@update - Error', [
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
     * Remove a specific reference file from an art request
     */
    public function removeReferenceFile(Request $request, Service $service)
    {
        try {
            $artDetails = $service->artDetails;
            if (!$artDetails) {
                return response()->json(['error' => 'Art details not found'], 404);
            }

            $index = $request->input('index');
            
            // Parse current reference files
            $files = [];
            try {
                $parsed = json_decode($artDetails->reference_file, true);
                $files = is_array($parsed) ? $parsed : [];
            } catch (\Throwable $e) {
                $files = [];
            }

            // Remove file at specified index
            if (isset($files[$index])) {
                $filePath = $files[$index];
                
                // Delete from storage
                if ($filePath && Storage::disk('public')->exists($filePath)) {
                    Storage::disk('public')->delete($filePath);
                }
                
                // Remove from array
                array_splice($files, $index, 1);
            }

            // Update with remaining files (or null if empty)
            $artDetails->update([
                'reference_file' => !empty($files) ? json_encode($files) : null
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Arquivo removido com sucesso',
            ]);
        } catch (\Throwable $exception) {
            \Log::error('ServiceArtController@removeReferenceFile - Error', [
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
     * Assign a collaborator to an art request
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

        $service->artDetails()->update([
            'status' => 'in_progress',
        ]);

        return redirect()->back()
            ->with('success', 'Designer atribuído com sucesso!');
    }

    /**
     * Reject a service art with comment (text or audio)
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
                $audioPath = $audioFile->store("service/{$service->id}/rejected", 'public');
            }

            // Create comment
            \App\Models\ServiceComment::create([
                'service_id' => $service->id,
                'user_id' => auth()->id(),
                'comment_text' => $request->comment_text,
                'audio_path' => $audioPath,
            ]);

            // Update service status to rejected
            $service->update(['status' => 'rejected']);
            $service->artDetails()->update(['status' => 'rejected']);

            return redirect()->back()
                ->with('success', 'Serviço rejeitado com novo comentário enviado!');
        } catch (\Throwable $exception) {
            \Log::error('ServiceArtController@reject - Error', [
                'message' => $exception->getMessage(),
                'file' => $exception->getFile(),
                'line' => $exception->getLine(),
            ]);

            return redirect()->back()
                ->with('error', 'Erro ao rejeitar solicitação: ' . $exception->getMessage());
        }
    }
}
