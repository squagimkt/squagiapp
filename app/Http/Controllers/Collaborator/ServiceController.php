<?php

namespace App\Http\Controllers\Collaborator;

use App\Http\Controllers\Controller;
use App\Models\Service;
use App\Models\ServiceLogo;
use App\Models\ServiceArt;
use App\Services\StorageManager;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\Storage;

class ServiceController extends Controller
{
    /**
     * Display a listing of services for the collaborator (logos + arts)
     */
    public function index(Request $request)
    {
        try {
            $userId = auth()->id();
            $perPage = $request->get('perPage', 25);
            $search = $request->get('q', '');
            $statusFilter = $request->get('status', '');
            $priorityFilter = $request->get('priority', '');
            $typeFilter = $request->get('type', ''); // logo, art, or empty for both

            \Log::info('ServiceController@index - Request params:', [
                'userId' => $userId,
                'typeFilter' => $typeFilter,
                'statusFilter' => $statusFilter,
                'priorityFilter' => $priorityFilter,
                'search' => $search,
            ]);

            // Build logos query
            $logosQuery = ServiceLogo::with([
                'service.company',
                'service.collaborator',
                'service.creator'
            ])
            ->whereHas('service', function ($subQuery) use ($userId) {
                $subQuery->where('type', 'logo')
                    ->where(function ($query) use ($userId) {
                        $query->where('collaborator_id', $userId)
                            ->orWhereNull('collaborator_id');
                    });
            })
            ->whereNotIn('status', ['waiting_payment', 'canceled']);

            // Build arts query
            $artsQuery = ServiceArt::with([
                'service.company',
                'service.collaborator',
                'service.creator'
            ])
            ->whereHas('service', function ($subQuery) use ($userId) {
                $subQuery->where('type', 'art')
                    ->where(function ($query) use ($userId) {
                        $query->where('collaborator_id', $userId)
                            ->orWhereNull('collaborator_id');
                    });
            })
            ->whereNotIn('status', ['waiting_payment', 'canceled']);

            // Apply type filter
            $shouldIncludeLogos = empty($typeFilter) || $typeFilter === 'logo';
            $shouldIncludeArts = empty($typeFilter) || $typeFilter === 'art';

            \Log::info('ServiceController@index - Include filters:', [
                'shouldIncludeLogos' => $shouldIncludeLogos,
                'shouldIncludeArts' => $shouldIncludeArts,
            ]);

            // Apply search filter to logos
            if ($search) {
                $logosQuery->where(function ($q) use ($search) {
                    $q->whereHas('service.company', function ($sq) use ($search) {
                        $sq->where('name', 'like', "%{$search}%");
                    })
                    ->orWhereHas('service.collaborator', function ($sq) use ($search) {
                        $sq->where('name', 'like', "%{$search}%");
                    });
                });
            }

            // Apply search filter to arts
            if ($search) {
                $artsQuery->where(function ($q) use ($search) {
                    $q->whereHas('service.company', function ($sq) use ($search) {
                        $sq->where('name', 'like', "%{$search}%");
                    })
                    ->orWhereHas('service.collaborator', function ($sq) use ($search) {
                        $sq->where('name', 'like', "%{$search}%");
                    });
                });
            }

            // Apply status filter
            if ($statusFilter) {
                $logosQuery->where('status', $statusFilter);
                $artsQuery->where('status', $statusFilter);
            }

            // Apply priority filter
            if ($priorityFilter) {
                $logosQuery->whereHas('service', function ($q) use ($priorityFilter) {
                    $q->where('priority', $priorityFilter);
                });
                $artsQuery->where('priority', $priorityFilter);
            }

            // Get all logos and arts for statistics (ALWAYS include both, regardless of filter)
            $allLogosForStats = (clone $logosQuery)->get();
            $allArtsForStats = (clone $artsQuery)->get();
            
            \Log::info('ServiceController@index - Stats Query Results:', [
                'logosRaw' => $allLogosForStats->map(fn($item) => [
                    'id' => $item->id,
                    'status' => $item->status,
                    'service_id' => $item->service_id,
                ])->toArray(),
                'artsRaw' => $allArtsForStats->map(fn($item) => [
                    'id' => $item->id,
                    'status' => $item->status,
                    'service_id' => $item->service_id,
                ])->toArray(),
            ]);
            
            // Use concat() instead of merge() to preserve all items (merge deduplicates by ID)
            $allItemsForStats = $allLogosForStats->concat($allArtsForStats);

            // Get filtered items for display (respects type filter)
            $allLogos = $shouldIncludeLogos ? (clone $logosQuery)->get() : collect();
            $allArts = $shouldIncludeArts ? (clone $artsQuery)->get() : collect();
            $allItems = $allLogos->merge($allArts);

            \Log::info('ServiceController@index - Statistics collection:', [
                'shouldIncludeLogos' => $shouldIncludeLogos,
                'shouldIncludeArts' => $shouldIncludeArts,
                'allLogosCount' => $allLogos->count(),
                'allArtsCount' => $allArts->count(),
                'allItemsCount' => $allItems->count(),
                'statsLogosCount' => $allLogosForStats->count(),
                'statsArtsCount' => $allArtsForStats->count(),
                'statsAllItemsCount' => $allItemsForStats->count(),
            ]);

            $statistics = [
                'total' => $allItemsForStats->count(),
                'pending' => $allItemsForStats->filter(fn($l) => $l->status == 'pending')->count(),
                'in_progress' => $allItemsForStats->filter(fn($l) => $l->status == 'in_progress')->count(),
                'awaiting_review' => $allItemsForStats->filter(fn($l) => $l->status == 'awaiting_review')->count(),
                'rejected' => $allItemsForStats->filter(fn($l) => $l->status == 'rejected')->count(),
                'completed' => $allItemsForStats->filter(fn($l) => $l->status == 'completed')->count(),
            ];

            \Log::info('ServiceController@index - Statistics breakdown:', [
                'allItemsForStats' => $allItemsForStats->map(fn($item) => [
                    'id' => $item->id,
                    'status' => $item->status,
                    'type' => class_basename($item),
                ])->toArray(),
                'statistics' => $statistics,
            ]);

            // Get paginated results
            $logos = $shouldIncludeLogos ? $logosQuery->get() : collect();
            $arts = $shouldIncludeArts ? $artsQuery->get() : collect();
            
            \Log::info('ServiceController@index - Results count:', [
                'logosCount' => $logos->count(),
                'artsCount' => $arts->count(),
            ]);

            // Combine results - use concat() instead of merge() to preserve all items
            // merge() treats items with same ID as duplicates, concat() preserves all
            $merged = $logos->concat($arts);

            \Log::info('ServiceController@index - After merge:', [
                'mergedCount' => $merged->count(),
                'mergedItems' => $merged->map(fn($item) => [
                    'id' => $item->id,
                    'status' => $item->status,
                    'priority' => $item->priority ?? $item->service?->priority,
                    'service_company_name' => $item->service?->company?->name,
                ])->toArray(),
            ]);

            // Sort by status order, then priority, then created_at
            $sorted = $merged->sort(function ($a, $b) {
                $statusOrder = ['rejected' => 1, 'in_progress' => 2, 'pending' => 3, 'awaiting_review' => 4, 'completed' => 5];
                $priorityOrder = ['urgent' => 1, 'high' => 2, 'medium' => 3, 'low' => 4];

                $statusA = $statusOrder[$a->status] ?? 6;
                $statusB = $statusOrder[$b->status] ?? 6;

                if ($statusA !== $statusB) {
                    return $statusA <=> $statusB;
                }

                $priorityA = $priorityOrder[$a->priority] ?? 5;
                $priorityB = $priorityOrder[$b->priority] ?? 5;

                if ($priorityA !== $priorityB) {
                    return $priorityA <=> $priorityB;
                }

                return $b->created_at <=> $a->created_at;
            });

            // Manual pagination
            $total = $sorted->count();
            $page = $request->get('page', 1);
            $offset = ($page - 1) * $perPage;
            $items = $sorted->slice($offset, $perPage)->values();
            $lastPage = ceil($total / $perPage);

            \Log::info('ServiceController@index - After pagination:', [
                'totalAfterSort' => $total,
                'page' => $page,
                'itemsInCurrentPage' => $items->count(),
                'itemInfo' => $items->map(fn($item) => [
                    'id' => $item->id,
                    'status' => $item->status,
                    'service_type' => $item->service?->type,
                ])->toArray(),
            ]);

            // Create pagination object
            $services = new \Illuminate\Pagination\Paginator(
                $items,
                $perPage,
                $page,
                [
                    'path' => $request->url(),
                    'query' => $request->query(),
                ]
            );
            $services->setPageName('page');

            \Log::info('ServiceController@index - Final Inertia props:', [
                'servicesCount' => $services->count(),
                'servicesFirstItem' => $services->count() > 0 ? [
                    'id' => $services->items()[0]->id ?? null,
                    'status' => $services->items()[0]->status ?? null,
                    'service_type' => $services->items()[0]->service?->type ?? null,
                ] : 'EMPTY',
            ]);

            return Inertia::render('collaborator/designer/services/Index', [
                'services' => $services,
                'filters' => [
                    'perPage' => $perPage,
                    'q' => $search,
                    'status' => $statusFilter,
                    'priority' => $priorityFilter,
                    'type' => $typeFilter,
                ],
                'statistics' => $statistics,
            ]);
        } catch (\Throwable $exception) {
            \Log::error('CollaboratorServiceController@index - Error', [
                'message' => $exception->getMessage(),
                'file' => $exception->getFile(),
                'line' => $exception->getLine(),
            ]);
            throw $exception;
        }
    }

    /**
     * Show a specific service
     */
    public function show(Service $service)
    {
        try {
            $userId = auth()->id();

            // Load relationships first
            $service->load([
                'company.colors',
                'company.fonts',
                'company.socials',
                'company.site',
                'company.logo',
                'company.logotipos',
                'collaborator',
                'creator',
                'comments.user'
            ]);

            // Initialize variables
            $logoDetails = null;
            $artDetails = null;

            // Check if user can view this service
            if ($service->type === 'logo') {
                // Load the logo details separately using the relationship
                $logoDetails = $service->logoDetails()->first();

                if ($logoDetails) {
                    // Check access based on logo details status
                    if ($logoDetails->status === 'pending' && $service->collaborator_id === null) {
                        // Unassigned pending logo - collaborator can view
                    } elseif ($service->collaborator_id === $userId) {
                        // Assigned to current user - can view
                    } else {
                        abort(403, 'Acesso negado.');
                    }

                    // Merge logo details into service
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
                } else {
                    abort(404, 'Detalhes do logotipo não encontrados.');
                }
            } elseif ($service->type === 'art') {
                // Load the art details separately using the relationship
                $artDetails = $service->artDetails()->first();

                if ($artDetails) {
                    // Check access based on art details status
                    if ($artDetails->status === 'pending' && $service->collaborator_id === null) {
                        // Unassigned pending art - collaborator can view
                    } elseif ($service->collaborator_id === $userId) {
                        // Assigned to current user - can view
                    } else {
                        abort(403, 'Acesso negado.');
                    }

                    // Merge art details into service
                    $service->type = $artDetails->type;
                    $service->briefing = $artDetails->briefing;
                    $service->priority = $artDetails->priority;
                    $service->reference_file = $artDetails->reference_file;
                    // Adicionar campos de descrição
                    $service->description = $artDetails->description;
                    $service->description_type = $artDetails->description_type;
                    $service->description_feed = $artDetails->description_feed;
                    $service->audio_file = $artDetails->audio_file;
                    // Adicionar campos de configuração técnica
                    $service->for_graphic_printing = $artDetails->for_graphic_printing;
                    $service->width = $artDetails->width;
                    $service->height = $artDetails->height;
                    $service->unit = $artDetails->unit;
                    $service->art_quantity = $artDetails->art_quantity;
                    $service->printing_type = $artDetails->printing_type;
                    // Adicionar campos de entrega
                    $service->feed_file = $artDetails->feed_file;
                    $service->story_file = $artDetails->story_file;
                    $service->custom_file = $artDetails->custom_file;
                    $service->template_file = $artDetails->template_file;
                } else {
                    abort(404, 'Detalhes da arte não encontrados.');
                }
            } else {
                abort(400, 'Tipo de serviço inválido.');
            }

            // Load submitted art files (type_file = 'imag') for display - ordered by latest first
            $artFilesSubmitted = [];
            if ($artDetails) {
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
            }

            // Determine which show component to render based on service type
            $componentPath = $service->type === 'logo' 
                ? 'collaborator/designer/services/show/logo'
                : 'collaborator/designer/services/show/art';

            return Inertia::render($componentPath, [
                'service' => $service,
                'artFilesSubmitted' => $artFilesSubmitted,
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
            \Log::error('CollaboratorServiceController@show - Error', [
                'message' => $exception->getMessage(),
                'file' => $exception->getFile(),
                'line' => $exception->getLine(),
                'trace' => $exception->getTraceAsString(),
            ]);
            throw $exception;
        }
    }

    /**
     * Assign service to the current collaborator
     */
    public function assign(Service $service)
    {
        $userId = auth()->id();

        // Can only assign if no collaborator is assigned and status is pending
        if ($service->collaborator_id !== null || $service->status !== 'pending') {
            return redirect()->back()
                ->with('error', 'Este serviço não está disponível para atribuição.');
        }

        $service->update([
            'collaborator_id' => $userId,
        ]);

        // Update service details status to in_progress based on type
        if ($service->type === 'logo') {
            $service->logoDetails()->update([
                'status' => 'in_progress',
            ]);
        } elseif ($service->type === 'art') {
            $service->artDetails()->update([
                'status' => 'in_progress',
            ]);
        }

        return redirect()->back()
            ->with('success', 'Serviço atribuído com sucesso!');
    }

    /**
     * Start work on a service (create work session)
     */
    public function start(Service $service)
    {
        try {
            $userId = auth()->id();

            // Get details based on service type
            if ($service->type === 'logo') {
                $details = $service->logoDetails()->first();
                $detailsLabel = 'Detalhes do logotipo';
            } elseif ($service->type === 'art') {
                $details = $service->artDetails()->first();
                $detailsLabel = 'Detalhes da arte';
            } else {
                return redirect()->back()
                    ->with('error', 'Tipo de serviço inválido.');
            }

            if (!$details) {
                return redirect()->back()
                    ->with('error', $detailsLabel . ' não encontrados.');
            }

            // Can only start if unassigned pending or assigned to current user
            if ($details->status === 'pending' && $service->collaborator_id === null) {
                // Unassigned pending - can start and assign
                $service->update(['collaborator_id' => $userId, 'status' => 'in_progress']);
                $details->update(['status' => 'in_progress']);
            } elseif ($service->collaborator_id === $userId && $details->status === 'pending') {
                // Already assigned to user - just update status
                $service->update(['status' => 'in_progress']);
                $details->update(['status' => 'in_progress']);
            } else {
                return redirect()->back()
                    ->with('error', 'Este serviço não pode ser iniciado.');
            }

            // Create work session
            $workSession = $service->workSessions()->create([
                'collaborator_id' => $userId,
            ]);

            return redirect()->back()
                ->with('success', 'Trabalho iniciado com sucesso!');
        } catch (\Throwable $exception) {
            \Log::error('CollaboratorServiceController@start - Error', [
                'message' => $exception->getMessage(),
                'file' => $exception->getFile(),
                'line' => $exception->getLine(),
                'trace' => $exception->getTraceAsString(),
            ]);
            return redirect()->back()
                ->with('error', 'Erro ao iniciar trabalho. Tente novamente.');
        }
    }

    /**
     * Adjust work on a rejected service (create new work session)
     */
    public function adjust(Service $service)
    {
        try {
            $userId = auth()->id();

            if ($service->collaborator_id !== $userId) {
                if (request()->expectsJson() || request()->wantsJson()) {
                    return response()->json(['error' => 'Você não tem permissão para ajustar este serviço.'], 403);
                }
                return redirect()->back()
                    ->with('error', 'Você não tem permissão para ajustar este serviço.');
            }

            // Get details based on service type
            if ($service->type === 'logo') {
                $details = $service->logoDetails()->first();
                $detailsLabel = 'Detalhes do logotipo';
            } elseif ($service->type === 'art') {
                $details = $service->artDetails()->first();
                $detailsLabel = 'Detalhes da arte';
            } else {
                if (request()->expectsJson() || request()->wantsJson()) {
                    return response()->json(['error' => 'Tipo de serviço inválido.'], 400);
                }
                return redirect()->back()
                    ->with('error', 'Tipo de serviço inválido.');
            }

            if (!$details) {
                if (request()->expectsJson() || request()->wantsJson()) {
                    return response()->json(['error' => $detailsLabel . ' não encontrados.'], 404);
                }
                return redirect()->back()
                    ->with('error', $detailsLabel . ' não encontrados.');
            }

            // Only allow adjust if service was rejected (check both service and details status)
            if ($service->status !== 'rejected' && $details->status !== 'rejected') {
                if (request()->expectsJson() || request()->wantsJson()) {
                    return response()->json(['error' => 'Este serviço não foi rejeitado.'], 400);
                }
                return redirect()->back()
                    ->with('error', 'Este serviço não foi rejeitado.');
            }

            // Update details status back to in_progress
            $details->update([
                'status' => 'in_progress',
            ]);

            // Also update service status if not already in_progress
            if ($service->status !== 'in_progress') {
                $service->update([
                    'status' => 'in_progress',
                ]);
            }

            // Create new work session for this adjustment
            $workSession = $service->workSessions()->create([
                'collaborator_id' => $userId,
            ]);

            if (request()->expectsJson() || request()->wantsJson()) {
                return response()->json(['success' => true, 'message' => 'Ajustes liberados! Você pode reenviar os arquivos.']);
            }

            return redirect()->back()
                ->with('success', 'Ajustes liberados! Você pode reenviar os arquivos.');
        } catch (\Throwable $exception) {
            \Log::error('CollaboratorServiceController@adjust - Error', [
                'message' => $exception->getMessage(),
                'file' => $exception->getFile(),
                'line' => $exception->getLine(),
                'trace' => $exception->getTraceAsString(),
            ]);
            if (request()->expectsJson() || request()->wantsJson()) {
                return response()->json(['error' => 'Erro ao liberar ajustes. Tente novamente.'], 500);
            }
            return redirect()->back()
                ->with('error', 'Erro ao liberar ajustes. Tente novamente.');
        }
    }

    /**
     * Upload file for service delivery (colorida, white, etc)
     */
    public function uploadFile(Service $service, Request $request)
    {
        try {
            $userId = auth()->id();

            // Check permissions
            if ($service->collaborator_id !== $userId) {
                return redirect()->back()
                    ->with('error', 'Você não tem permissão para editar este serviço.');
            }

            // Get details based on service type
            if ($service->type === 'logo') {
                $details = $service->logoDetails()->first();
                $allowedFields = ['favicon', 'colored', 'white', 'black_white', 'brand_identity', 'vectorized', 'logo_file'];
            } elseif ($service->type === 'art') {
                $details = $service->artDetails()->first();
                $allowedFields = ['feed_file', 'story_file', 'custom_file', 'template_file'];
            } else {
                return redirect()->back()
                    ->with('error', 'Tipo de serviço inválido.');
            }

            if (!$details) {
                return redirect()->back()
                    ->with('error', 'Detalhes do serviço não encontrados.');
            }

            // Process allowed fields for upload
            $storageManager = new StorageManager();
            
            foreach ($allowedFields as $field) {
                if ($request->hasFile($field)) {
                    // Delete old file if it exists
                    if (!empty($details->$field) && Storage::disk('public')->exists($details->$field)) {
                        Storage::disk('public')->delete($details->$field);
                        \Log::info("Old file deleted for {$field}", [
                            'service_id' => $service->id,
                            'old_path' => $details->$field,
                        ]);
                    }

                    // Store the file
                    $file = $request->file($field);
                    $path = $storageManager->storeFinalFile($file, $service->id);
                    
                    // Update the database
                    $details->update([
                        $field => $path,
                    ]);
                }
            }

            return redirect()->back()
                ->with('success', 'Arquivo enviado com sucesso!');
        } catch (\Throwable $exception) {
            \Log::error('CollaboratorServiceController@uploadFile - Error', [
                'message' => $exception->getMessage(),
                'file' => $exception->getFile(),
                'line' => $exception->getLine(),
                'trace' => $exception->getTraceAsString(),
            ]);
            return redirect()->back()
                ->with('error', 'Erro ao enviar arquivo. Tente novamente.');
        }
    }

    /**
     * Submit delivery - Change service details status from in_progress to awaiting_review
     */
    public function submitDelivery(Request $request, Service $service)
    {
        try {
            // Check if user is the collaborator assigned to this service
            if ($service->collaborator_id !== auth()->id()) {
                return response()->json([
                    'error' => 'Você não tem permissão para submeter esta entrega.'
                ], 403);
            }

            // Get the service details based on type
            if ($service->type === 'logo') {
                $details = ServiceLogo::where('service_id', $service->id)->first();
                $allowedFields = ['favicon', 'colored', 'white', 'black_white', 'brand_identity', 'vectorized', 'logo_file'];
                $detailsLabel = 'Detalhes da logo';
            } elseif ($service->type === 'art') {
                $details = ServiceArt::where('service_id', $service->id)->first();
                $allowedFields = ['feed_file', 'story_file', 'custom_file', 'template_file'];
                $detailsLabel = 'Detalhes da arte';
            } else {
                return response()->json([
                    'error' => 'Tipo de serviço inválido.'
                ], 400);
            }
            
            if (!$details) {
                return response()->json([
                    'error' => $detailsLabel . ' não encontrados.'
                ], 404);
            }

            // Process uploaded files
            $storageManager = new StorageManager();
            $updatedFields = [];
            
            foreach ($allowedFields as $field) {
                if ($request->hasFile($field)) {
                    // Delete old file if it exists
                    if (!empty($details->$field) && Storage::disk('public')->exists($details->$field)) {
                        Storage::disk('public')->delete($details->$field);
                        \Log::info("Old file deleted for {$field}", [
                            'service_id' => $service->id,
                            'old_path' => $details->$field,
                        ]);
                    }

                    $file = $request->file($field);
                    // Store the file in service/{$service->id}/
                    $path = $storageManager->storeFinalFile($file, $service->id);
                    $updatedFields[$field] = $path;
                }
            }

            // Update details with uploaded files
            if (!empty($updatedFields)) {
                $details->update($updatedFields);
            }

            // Update status to awaiting_review
            $details->update([
                'status' => 'awaiting_review',
            ]);

            // Update service status
            $service->update([
                'status' => 'awaiting_review',
            ]);

            // Fill completed_at in service_work_sessions for this collaborator and service
            $workSession = \DB::table('service_work_sessions')
                ->where('service_id', $service->id)
                ->where('collaborator_id', auth()->id())
                ->whereNull('completed_at')
                ->first();

            if ($workSession) {
                \DB::table('service_work_sessions')
                    ->where('id', $workSession->id)
                    ->update(['completed_at' => now()]);
            }

            return response()->json([
                'success' => 'Entrega realizada com sucesso! Aguardando revisão do cliente.'
            ], 200);
        } catch (\Throwable $exception) {
            \Log::error('CollaboratorServiceController@submitDelivery - Error', [
                'message' => $exception->getMessage(),
                'file' => $exception->getFile(),
                'line' => $exception->getLine(),
                'trace' => $exception->getTraceAsString(),
            ]);
            return response()->json([
                'error' => 'Erro ao submeter entrega. Tente novamente.'
            ], 500);
        }
    }

    /**
     * Check service status for realtime updates (like invoice status polling)
     */
    public function checkStatus(Service $service)
    {
        try {
            $userId = auth()->id();

            // Load the current service data based on type
            if ($service->type === 'logo') {
                $service->load('collaborator', 'logoDetails');
            } elseif ($service->type === 'art') {
                $service->load('collaborator', 'artDetails');
            } else {
                return response()->json([
                    'success' => false,
                    'error' => 'Tipo de serviço inválido.'
                ], 400);
            }

            // Get details based on service type
            if ($service->type === 'logo') {
                $details = $service->logoDetails()->first();
            } else {
                $details = $service->artDetails()->first();
            }
            
            if (!$details) {
                return response()->json([
                    'success' => false,
                    'error' => 'Detalhes do serviço não encontrados.'
                ], 404);
            }

            // For polling purposes, allow any authenticated designer to check status
            // This enables real-time notifications when another designer picks up the service
            // Security: Only non-canceled services, and only for authenticated users
            
            if ($service->status === 'canceled') {
                return response()->json([
                    'success' => false,
                    'error' => 'Serviço foi cancelado.'
                ], 403);
            }

            // Return service status
            return response()->json([
                'success' => true,
                'service_id' => $service->id,
                'collaborator_id' => $service->collaborator_id,
                'collaborator_name' => $service->collaborator?->name,
                'status' => $details->status,
                'service_status' => $service->status,
            ]);
        } catch (\Throwable $exception) {
            \Log::error('CollaboratorServiceController@checkStatus - Error', [
                'message' => $exception->getMessage(),
                'file' => $exception->getFile(),
                'line' => $exception->getLine(),
                'trace' => $exception->getTraceAsString(),
            ]);
            return response()->json([
                'success' => false,
                'error' => 'Erro ao verificar status.'
            ], 500);
        }
    }

    /**
     * Submit art files for service_art_files table
     */
    public function submitArt(Request $request, Service $service)
    {
        try {
            // Check if user is the collaborator assigned to this service
            if ($service->collaborator_id !== auth()->id()) {
                return response()->json([
                    'error' => 'Você não tem permissão para submeter esta entrega.'
                ], 403);
            }

            // Get the service art details
            $serviceArt = ServiceArt::where('service_id', $service->id)->first();

            if (!$serviceArt) {
                return response()->json([
                    'error' => 'Serviço de arte não encontrado.'
                ], 404);
            }

            // DELETE ALL existing service_art_files AND their storage files before saving new ones
            $existingFiles = \App\Models\ServiceArtFile::where('service_art_id', $serviceArt->id)
                ->get();

            $totalFilesDeleted = 0;

            foreach ($existingFiles as $existingFile) {
                if ($existingFile->file) {
                    // Check if file field is JSON array (multiple files) or single string
                    $filePaths = [];
                    
                    try {
                        // Try to decode as JSON
                        $decoded = json_decode($existingFile->file, true);
                        if (is_array($decoded)) {
                            $filePaths = $decoded;
                        } else {
                            // If decode returns non-array, treat original as single path
                            $filePaths = [$existingFile->file];
                        }
                    } catch (\Exception $e) {
                        // If JSON decode fails, treat as single path string
                        $filePaths = [$existingFile->file];
                    }

                    // Delete each file from storage
                    foreach ($filePaths as $filePath) {
                        if (!$filePath) continue;

                        // Try to delete as-is (relative path)
                        if (\Storage::disk('public')->exists($filePath)) {
                            \Storage::disk('public')->delete($filePath);
                            \Log::info("✅ Deleted file from storage: {$filePath}");
                            $totalFilesDeleted++;
                        } else {
                            // Try with storage/ prefix if it doesn't exist
                            $altPath = 'storage/' . $filePath;
                            if (\Storage::disk('public')->exists($altPath)) {
                                \Storage::disk('public')->delete($altPath);
                                \Log::info("✅ Deleted file from storage with prefix: {$altPath}");
                                $totalFilesDeleted++;
                            } else {
                                \Log::warning("⚠️ File not found in storage: {$filePath}");
                            }
                        }
                    }
                }
            }

            // Delete ALL records from database for this service_art
            $deletedCount = \App\Models\ServiceArtFile::where('service_art_id', $serviceArt->id)
                ->delete();
            
            \Log::info("🗑️ Deleted {$deletedCount} service_art_file records from database");
            \Log::info("📁 Total storage files deleted: {$totalFilesDeleted}");

            // DEBUG: Log incoming request
            \Log::info('=== SUBMIT ART EVENT START ===', [
                'service_id' => $service->id,
                'service_art_id' => $serviceArt->id,
                'service_type' => $serviceArt->type,
                'for_graphic_printing' => $serviceArt->for_graphic_printing,
                'has_files' => $request->hasFile('files'),
            ]);

            // Validate files are present
            if (!$request->hasFile('files')) {
                return response()->json([
                    'error' => 'Nenhum arquivo foi enviado.'
                ], 400);
            }

            // Get all files
            $files = $request->file('files');
            if (!is_array($files)) {
                $files = [$files];
            }

            // DETAILED DEBUG: List all received files
            $fileDetails = array_map(function($file, $index) {
                return [
                    'index' => $index,
                    'name' => $file->getClientOriginalName(),
                    'original_extension' => $file->getClientOriginalExtension(),
                    'extension_lower' => strtolower($file->getClientOriginalExtension()),
                    'size' => $file->getSize(),
                    'mime_type' => $file->getMimeType(),
                ];
            }, $files, array_keys($files));

            \Log::info('Received files details:', $fileDetails);

            $type = $serviceArt->type;

            // Store files based on service type
            $storageManager = new StorageManager();
            
            if ($type === 'feed') {
                // Feed: 1 line with 1 image (type_file = imag)
                $file = $files[0];
                $path = $storageManager->storeFinalFile($file, $service->id);

                \App\Models\ServiceArtFile::create([
                    'service_art_id' => $serviceArt->id,
                    'file' => $path,
                    'type_file' => 'imag',
                    'type' => 'feed',
                    'privacy' => true,
                ]);
            } elseif ($type === 'story') {
                // Story: 1 line with 1 image (type_file = imag)
                $file = $files[0];
                $path = $storageManager->storeFinalFile($file, $service->id);

                \App\Models\ServiceArtFile::create([
                    'service_art_id' => $serviceArt->id,
                    'file' => $path,
                    'type_file' => 'imag',
                    'type' => 'story',
                    'privacy' => true,
                ]);
            } elseif ($type === 'feed_story') {
                // Feed + Story: 2 lines (both type_file = imag)
                $feedFile = $files[0];
                $storyFile = $files[1] ?? null;

                // Feed file
                $feedPath = $storageManager->storeFinalFile($feedFile, $service->id);

                \App\Models\ServiceArtFile::create([
                    'service_art_id' => $serviceArt->id,
                    'file' => $feedPath,
                    'type_file' => 'imag',
                    'type' => 'feed',
                    'privacy' => true,
                ]);

                // Story file
                if ($storyFile) {
                    $storyPath = $storageManager->storeFinalFile($storyFile, $service->id);

                    \App\Models\ServiceArtFile::create([
                        'service_art_id' => $serviceArt->id,
                        'file' => $storyPath,
                        'type_file' => 'imag',
                        'type' => 'story',
                        'privacy' => true,
                    ]);
                }
            } elseif ($type === 'custom') {
                if ($serviceArt->for_graphic_printing) {
                    // Graphic: 2 lines
                    // Frontend sends files in separate FormData fields:
                    // - design_file: single design file (PSD/AI/CDR/PDF)
                    // - files: array of preview images (PNG/JPG/JPEG/WEBP)

                    $designFiles = [];
                    $previewFiles = [];

                    // Get design file from separate FormData field
                    if ($request->hasFile('design_file')) {
                        $designFile = $request->file('design_file');
                        if ($designFile) {
                            $designFiles[] = $designFile;
                        }
                    }

                    // Get preview files from 'files' FormData field
                    // CRITICAL: Log ALL available files BEFORE accessing 'files' key
                    $allRequestFiles = $request->allFiles();
                    \Log::info('🟠 ALL FILES IN REQUEST (allFiles):', [
                        'count' => count($allRequestFiles),
                        'keys' => array_keys($allRequestFiles),
                        'files_details' => array_map(function($key) use ($allRequestFiles) {
                            $fileData = $allRequestFiles[$key];
                            if (is_array($fileData)) {
                                return [
                                    'key' => $key,
                                    'count' => count($fileData),
                                    'items' => array_map(fn($f) => [
                                        'name' => $f->getClientOriginalName() ?? 'N/A',
                                        'size' => $f->getSize() ?? 0,
                                    ], $fileData),
                                ];
                            } else {
                                return [
                                    'key' => $key,
                                    'is_single' => true,
                                    'name' => $fileData->getClientOriginalName() ?? 'N/A',
                                    'size' => $fileData->getSize() ?? 0,
                                ];
                            }
                        }, array_keys($allRequestFiles)),
                    ]);

                    if ($request->hasFile('files') || $request->hasFile('files[]')) {
                        // Try 'files[]' first (array notation), then fall back to 'files'
                        $previewFilesInput = $request->file('files[]') ?? $request->file('files');
                        
                        // CRITICAL: Log raw request data FIRST  
                        \Log::info('🔵 RAW REQUEST DATA:', [
                            'request_has_files' => $request->hasFile('files'),
                            'request_has_files_array' => $request->hasFile('files[]'),
                            'request_all_keys' => array_keys($request->all()),
                            'request_file_keys' => array_keys($request->allFiles()),
                        ]);
                        
                        // Log the raw input before any processing
                        \Log::info('🟣 RAW PREVIEW FILES INPUT (before processing):', [
                            'is_null' => is_null($previewFilesInput),
                            'is_array' => is_array($previewFilesInput),
                            'type' => gettype($previewFilesInput),
                            'class' => is_object($previewFilesInput) ? get_class($previewFilesInput) : 'not_object',
                        ]);
                        
                        // EXTENSIVE DEBUG: Log the exact type and structure
                        \Log::info('🔍 EXTENSIVE DEBUG - Raw files input:', [
                            'is_array' => is_array($previewFilesInput),
                            'type' => gettype($previewFilesInput),
                            'class' => is_object($previewFilesInput) ? get_class($previewFilesInput) : 'not_object',
                            'count_if_array' => is_array($previewFilesInput) ? count($previewFilesInput) : 'N/A',
                        ]);
                        
                        // Ensure it's an array
                        if (!is_array($previewFilesInput)) {
                            $previewFilesInput = [$previewFilesInput];
                        }
                        $previewFiles = $previewFilesInput;
                        
                        // CRITICAL: Log how many files were actually retrieved
                        \Log::info('📥 PREVIEW FILES RETRIEVED FROM REQUEST:', [
                            'count' => count($previewFiles),
                            'files' => array_map(function($f) {
                                return [
                                    'name' => $f->getClientOriginalName(),
                                    'size' => $f->getSize(),
                                    'extension' => $f->getClientOriginalExtension(),
                                ];
                            }, $previewFiles),
                        ]);
                    } else {
                        \Log::warning('⚠️ NO FILES FIELD IN REQUEST', [
                            'has_files' => $request->hasFile('files'),
                        ]);
                    }

                    \Log::info('🔍 LOOP PROCESSING START - Processing preview files:', [
                        'count_to_process' => count($previewFiles),
                        'preview_files_array' => array_map(fn($f) => [
                            'name' => $f->getClientOriginalName(),
                            'size' => $f->getSize(),
                        ], $previewFiles),
                    ]);

                    // Log file details
                    if (!empty($previewFiles)) {
                        \Log::info('Preview files before loop:', array_map(fn($f) => [
                            'name' => $f->getClientOriginalName(),
                            'ext' => $f->getClientOriginalExtension(),
                            'size' => $f->getSize(),
                        ], $designFiles));
                    }

                    if (!empty($previewFiles)) {
                        \Log::info('Preview files:', array_map(fn($f) => [
                            'name' => $f->getClientOriginalName(),
                            'ext' => $f->getClientOriginalExtension(),
                            'size' => $f->getSize(),
                        ], $previewFiles));
                    }

                    // Line 1: design file (type_file = file)
                    if (!empty($designFiles)) {
                        $designFile = $designFiles[0];
                        // Preserve original extension for design files (CDR, PSD, AI, PDF)
                        $designPath = $storageManager->storeFinalFile($designFile, $service->id);

                        \Log::info('📁 Storing design file...', [
                            'filename' => $designFile->getClientOriginalName(),
                            'stored_path' => $designPath,
                            'type_file' => 'file',
                        ]);

                        $designRecord = \App\Models\ServiceArtFile::create([
                            'service_art_id' => $serviceArt->id,
                            'file' => $designPath,
                            'type_file' => 'file',
                            'type' => 'custom',
                            'privacy' => true,
                        ]);

                        \Log::info('✅ Design file record CREATED', [
                            'id' => $designRecord->id,
                            'service_art_id' => $designRecord->service_art_id,
                            'file' => $designRecord->file,
                            'type_file' => $designRecord->type_file,
                        ]);
                    } else {
                        \Log::warning('⚠️ NO DESIGN FILE FOUND', [
                            'service_id' => $service->id,
                        ]);
                    }

                    // Line 2: preview files array (type_file = imag)
                    if (!empty($previewFiles)) {
                        $previewPaths = [];

                        // CRITICAL: Log what we're about to iterate
                        \Log::info('🔴 CRITICAL BEFORE LOOP:', [
                            'is_array' => is_array($previewFiles),
                            'count' => count($previewFiles),
                            'type' => gettype($previewFiles),
                            'class' => is_object($previewFiles) ? get_class($previewFiles) : 'not_object',
                        ]);

                        \Log::info('🚀 START STORING PREVIEW FILES:', [
                            'total_files_in_array' => count($previewFiles),
                        ]);

                        // DETAILED LOOP LOGGING
                        $loop_index = 0;
                        foreach ($previewFiles as $idx => $previewFile) {
                            $loop_index++;
                            
                            \Log::info("  📝 LOOP ITERATION #$loop_index (idx=$idx):", [
                                'is_uploaded_file' => $previewFile instanceof \Illuminate\Http\UploadedFile,
                                'class' => get_class($previewFile),
                                'name' => $previewFile instanceof \Illuminate\Http\UploadedFile ? $previewFile->getClientOriginalName() : 'unknown',
                                'size' => $previewFile instanceof \Illuminate\Http\UploadedFile ? $previewFile->getSize() : 'unknown',
                            ]);

                            // Preserve original extension for preview images (PNG, JPG, JPEG, WEBP)
                            $extension = $previewFile->getClientOriginalExtension();
                            $filename = uniqid() . '.' . $extension;
                            $previewPath = $storageManager->storeFinalFile($previewFile, $service->id);
                            
                            \Log::info("  ✅ File #$loop_index stored:", [
                                'path' => $previewPath,
                            ]);
                            
                            $previewPaths[] = $previewPath;
                        }
                        
                        \Log::info('🔴 CRITICAL AFTER LOOP:', [
                            'total_loop_iterations' => $loop_index,
                            'total_paths_collected' => count($previewPaths),
                            'previewPaths_array' => $previewPaths,
                        ]);

                        \Log::info('📁 FINISHED STORING ALL PREVIEW FILES:', [
                            'total_files_processed' => count($previewFiles),
                            'total_paths_collected' => count($previewPaths),
                            'paths' => $previewPaths,
                        ]);

                        // Store as JSON array in file column
                        $jsonEncoded = json_encode($previewPaths);
                        
                        \Log::info('💾 BEFORE SAVING TO DATABASE:', [
                            'json_string' => $jsonEncoded,
                            'json_length' => strlen($jsonEncoded),
                            'decoded_count' => count(json_decode($jsonEncoded, true)),
                        ]);

                        $previewRecord = \App\Models\ServiceArtFile::create([
                            'service_art_id' => $serviceArt->id,
                            'file' => $jsonEncoded,
                            'type_file' => 'imag',
                            'type' => 'custom',
                            'privacy' => true,
                        ]);

                        \Log::info('✅ Preview files record CREATED', [
                            'id' => $previewRecord->id,
                            'service_art_id' => $previewRecord->service_art_id,
                            'file_from_db' => $previewRecord->file,
                            'file_from_db_decoded' => json_decode($previewRecord->file, true),
                            'type_file' => $previewRecord->type_file,
                            'preview_count' => count($previewPaths),
                        ]);
                    } else {
                        \Log::warning('⚠️ NO PREVIEW FILES FOUND', [
                            'service_id' => $service->id,
                        ]);
                    }
                } else {
                    // Custom without graphic: 1 line with array of images (type_file = imag)
                    $imagePaths = [];

                    foreach ($files as $file) {
                        // Preserve original extension for custom images (PNG, JPG, JPEG, WEBP)
                        $path = $storageManager->storeFinalFile($file, $service->id);
                        $imagePaths[] = $path;
                    }

                    // Store as JSON array in file column
                    \App\Models\ServiceArtFile::create([
                        'service_art_id' => $serviceArt->id,
                        'file' => json_encode($imagePaths),
                        'type_file' => 'imag',
                        'type' => 'custom',
                        'privacy' => true,
                    ]);
                }
            }

            // Update service art status to awaiting_review
            $serviceArt->update([
                'status' => 'awaiting_review',
            ]);

            // Update service status
            $service->update([
                'status' => 'awaiting_review',
            ]);

            // Fill completed_at in service_work_sessions for this collaborator and service
            $workSession = \DB::table('service_work_sessions')
                ->where('service_id', $service->id)
                ->where('collaborator_id', auth()->id())
                ->whereNull('completed_at')
                ->first();

            if ($workSession) {
                \DB::table('service_work_sessions')
                    ->where('id', $workSession->id)
                    ->update(['completed_at' => now()]);
            }

            return response()->json([
                'success' => 'Arquivos enviados com sucesso! Aguardando revisão do cliente.'
            ], 200);
        } catch (\Throwable $exception) {
            \Log::error('CollaboratorServiceController@submitArt - Error', [
                'message' => $exception->getMessage(),
                'file' => $exception->getFile(),
                'line' => $exception->getLine(),
                'trace' => $exception->getTraceAsString(),
            ]);
            return response()->json([
                'error' => 'Erro ao submeter entrega. Tente novamente.'
            ], 500);
        }
    }
}