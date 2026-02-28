<?php

namespace App\Http\Controllers\Collaborator;

use App\Http\Controllers\Controller;
use App\Models\Service;
use App\Models\ServiceLogo;
use App\Models\ServiceArt;
use Illuminate\Http\Request;
use Inertia\Inertia;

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

            // Get all logos and arts for statistics
            $allLogos = $shouldIncludeLogos ? (clone $logosQuery)->get() : collect();
            $allArts = $shouldIncludeArts ? (clone $artsQuery)->get() : collect();
            $allItems = $allLogos->merge($allArts);

            $statistics = [
                'total' => $allItems->count(),
                'pending' => $allItems->filter(fn($l) => $l->status == 'pending')->count(),
                'in_progress' => $allItems->filter(fn($l) => $l->status == 'in_progress')->count(),
                'awaiting_review' => $allItems->filter(fn($l) => $l->status == 'awaiting_review')->count(),
                'rejected' => $allItems->filter(fn($l) => $l->status == 'rejected')->count(),
                'completed' => $allItems->filter(fn($l) => $l->status == 'completed')->count(),
            ];

            // Get paginated results
            $logos = $shouldIncludeLogos ? $logosQuery->get() : collect();
            $arts = $shouldIncludeArts ? $artsQuery->get() : collect();
            
            // Merge results
            $merged = $logos->merge($arts);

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

            return Inertia::render('collaborator/services/Index', [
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

            // Load the logo details separately using the relationship
            $logoDetails = $service->logoDetails()->first();

            // Check if user can view this service
            // Check if service has a logo (type = 'logo') and user has access
            if ($service->type !== 'logo') {
                abort(403, 'Este serviço não é um logotipo.');
            }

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

            return Inertia::render('collaborator/services/Show', [
                'service' => $service,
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

        // Update logo details status to in_progress
        $service->logoDetails()->update([
            'status' => 'in_progress',
        ]);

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

            // Check if user can start this service
            if ($service->type !== 'logo') {
                return redirect()->back()
                    ->with('error', 'Este serviço não é um logotipo.');
            }

            $logoDetails = $service->logoDetails()->first();
            if (!$logoDetails) {
                return redirect()->back()
                    ->with('error', 'Detalhes do logotipo não encontrados.');
            }

            // Can only start if unassigned pending or assigned to current user
            if ($logoDetails->status === 'pending' && $service->collaborator_id === null) {
                // Unassigned pending - can start and assign
                $service->update(['collaborator_id' => $userId, 'status' => 'in_progress']);
                $logoDetails->update(['status' => 'in_progress']);
            } elseif ($service->collaborator_id === $userId && $logoDetails->status === 'pending') {
                // Already assigned to user - just update status
                $service->update(['status' => 'in_progress']);
                $logoDetails->update(['status' => 'in_progress']);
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

            // Check if user can adjust this service
            if ($service->type !== 'logo') {
                return redirect()->back()
                    ->with('error', 'Este serviço não é um logotipo.');
            }

            if ($service->collaborator_id !== $userId) {
                return redirect()->back()
                    ->with('error', 'Você não tem permissão para ajustar este serviço.');
            }

            $logoDetails = $service->logoDetails()->first();
            if (!$logoDetails) {
                return redirect()->back()
                    ->with('error', 'Detalhes do logotipo não encontrados.');
            }

            // Only allow adjust if service was rejected
            if ($logoDetails->status !== 'rejected') {
                return redirect()->back()
                    ->with('error', 'Este serviço não foi rejeitado.');
            }

            // Update logo details status back to in_progress
            $logoDetails->update([
                'status' => 'in_progress',
            ]);

            // Create new work session for this adjustment
            $workSession = $service->workSessions()->create([
                'collaborator_id' => $userId,
            ]);

            return redirect()->back()
                ->with('success', 'Ajustes liberados! Você pode reenviar os arquivos.');
        } catch (\Throwable $exception) {
            \Log::error('CollaboratorServiceController@adjust - Error', [
                'message' => $exception->getMessage(),
                'file' => $exception->getFile(),
                'line' => $exception->getLine(),
                'trace' => $exception->getTraceAsString(),
            ]);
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

            // Get logo details
            $logoDetails = $service->logoDetails()->first();
            if (!$logoDetails) {
                return redirect()->back()
                    ->with('error', 'Detalhes do logotipo não encontrados.');
            }

            // Allowed fields for upload
            $allowedFields = ['favicon', 'colored', 'white', 'black_white', 'brand_identity', 'vectorized', 'logo_file'];
            
            foreach ($allowedFields as $field) {
                if ($request->hasFile($field)) {
                    // Store the file
                    $file = $request->file($field);
                    $path = $file->store("services/{$service->id}", 'public');
                    
                    // Update the database
                    $logoDetails->update([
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
     * Submit delivery - Change service_logos status from in_progress to awaiting_review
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

            // Get the service logo
            $logoDetails = ServiceLogo::where('service_id', $service->id)->first();
            
            if (!$logoDetails) {
                return response()->json([
                    'error' => 'Detalhes da logo não encontrados.'
                ], 404);
            }

            // Process uploaded files
            $allowedFields = ['favicon', 'colored', 'white', 'black_white', 'brand_identity', 'vectorized', 'logo_file'];
            $updatedFields = [];
            
            foreach ($allowedFields as $field) {
                if ($request->hasFile($field)) {
                    $file = $request->file($field);
                    // Store the file
                    $path = $file->store("services/{$service->id}", 'public');
                    $updatedFields[$field] = $path;
                }
            }

            // Update logo details with uploaded files
            if (!empty($updatedFields)) {
                $logoDetails->update($updatedFields);
            }

            // Update status to awaiting_review
            $logoDetails->update([
                'status' => 'awaiting_review',
            ]);

            // Update service status
            $service->update([
                'logo_status' => 'awaiting_review',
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

            // Load the current service data
            $service->load('collaborator', 'logoDetails');

            // Basic validation
            if ($service->type !== 'logo') {
                return response()->json([
                    'success' => false,
                    'error' => 'Este serviço não é um logotipo.'
                ], 403);
            }

            $logoDetails = $service->logoDetails()->first();
            
            if (!$logoDetails) {
                return response()->json([
                    'success' => false,
                    'error' => 'Detalhes do logotipo não encontrados.'
                ], 404);
            }

            // For polling purposes, allow any authenticated designer to check status of logo services
            // This enables real-time notifications when another designer picks up the service
            // Security: Only non-canceled logo services, and only for authenticated users
            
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
                'status' => $logoDetails->status,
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
}