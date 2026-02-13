<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Models\Lead;
use App\Models\LeadStage;
use App\Models\Note;
use App\Models\Task;
use App\Http\Requests\StoreLeadRequest;

class LeadController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'q' => 'nullable|string|max:255',
            'stage_id' => 'nullable|integer|exists:lead_stages,id',
            'source_id' => 'nullable|integer|exists:lead_sources,id',
            'perPage' => 'nullable|integer|in:0,10,25,50,100,1000',
        ]);
        $perPage = (int) ($filters['perPage'] ?? 25);

        $query = Lead::with(['stage', 'source']);

        if (!empty($filters['q'])) {
            $q = $filters['q'];
            $query->where(function ($sub) use ($q) {
                $sub->where('id', 'like', "%{$q}%")
                    ->orWhere('first_name', 'like', "%{$q}%")
                    ->orWhere('last_name', 'like', "%{$q}%")
                    ->orWhere('email', 'like', "%{$q}%")
                    ->orWhere('phone', 'like', "%{$q}%");
            });
        }

        if (!empty($filters['stage_id'])) {
            $query->where('stage_id', $filters['stage_id']);
        }

        if (!empty($filters['source_id'])) {
            $query->where('source_id', $filters['source_id']);
        }

        $orderedQuery = $query->orderBy('created_at', 'desc');

        // Se perPage é 0 ou negativo, retorna todos os registros sem paginação
        if ($perPage <= 0) {
            $leadsCollection = $orderedQuery->get();
            
            $leadsData = [
                'data' => $leadsCollection->toArray(),
                'current_page' => 1,
                'last_page' => 1,
                'per_page' => $leadsCollection->count(),
                'total' => $leadsCollection->count(),
                'from' => 1,
                'to' => $leadsCollection->count(),
            ];
        } else {
            $page = max(1, (int) $request->input('page', 1));
            $leads = $orderedQuery->paginate($perPage, ['*'], 'page', $page)->withQueryString();
            
            $leadsData = [
                'data' => $leads->items(),
                'current_page' => $leads->currentPage(),
                'last_page' => $leads->lastPage(),
                'per_page' => $leads->perPage(),
                'total' => $leads->total(),
                'from' => $leads->firstItem() ?? 0,
                'to' => $leads->lastItem() ?? 0,
            ];
        }

        // 🚨 BLOCO JSON CRÍTICO PARA O DROPDOWN DO ORÇAMENTO
        if ($request->expectsJson() || $request->wantsJson()) {
            return response()->json([
                'data' => $leadsData['data'],
                'meta' => [
                    'current_page' => $leadsData['current_page'],
                    'last_page' => $leadsData['last_page'],
                    'total' => $leadsData['total'],
                ],
            ]);
        }

        // Carrega dados auxiliares apenas se for renderizar a página completa (Inertia)
        $stages = LeadStage::orderBy('position')->get();
        $sources = \App\Models\LeadSource::orderBy('position')->get();

        return Inertia::render('admin/leads/Index', [
            'leads' => $leadsData,
            'stages' => $stages,
            'sources' => $sources,
            'filters' => [
                'q' => $filters['q'] ?? null,
                'stage_id' => $filters['stage_id'] ?? null,
                'source_id' => $filters['source_id'] ?? null,
                'perPage' => $perPage,
            ],
        ]);
    }

    public function kanban()
    {
        $stages = LeadStage::with(['leads' => function ($q) {
            $q->with('source')->orderBy('created_at', 'desc');
        }])->orderBy('position')->get();
        $sources = \App\Models\LeadSource::orderBy('position')->get();
        return Inertia::render('admin/leads/Kanban', [
            'stages' => $stages,
            'sources' => $sources,
        ]);
    }

    public function show(Lead $lead)
    {
        $stages = LeadStage::orderBy('position')->get();
        $sources = \App\Models\LeadSource::orderBy('position')->get();
        return Inertia::render('admin/leads/Show', [
            'lead' => $lead,
            'stages' => $stages,
            'sources' => $sources,
        ]);
    }

    public function company(Lead $lead)
    {
        return Inertia::render('admin/leads/Company', [
            'lead' => $lead,
        ]);
    }

    public function store(StoreLeadRequest $request)
    {
        $data = $request->validated();

        $lead = Lead::create($data);

        return back();
    }

    public function update(Request $request, Lead $lead)
    {
        // Check if lead is in final stage with full data - protect from editing
        if ($this->isLeadLocked($lead)) {
            return $request->wantsJson()
                ? response()->json(['error' => 'Este Lead foi convertido em Cliente e não pode ser editado'], 403)
                : redirect()->route('admin.leads.index')->with('error', 'Este Lead foi convertido em Cliente e não pode ser editado');
        }

        $data = $request->validate([
            // Personal info
            'first_name' => 'sometimes|required|string|max:120',
            'last_name' => 'nullable|string|max:120',
            'email' => 'nullable|email|max:190',
            'phone' => 'nullable|string|max:50',
            'stage_id' => 'sometimes|required|exists:lead_stages,id',
            'source_id' => 'nullable|exists:lead_sources,id',
            // Company info
            'company_name' => 'nullable|string|max:255',
            'company_document' => 'nullable|string|max:50',
            'company_email' => 'nullable|email|max:190',
            'company_phone' => 'nullable|string|max:50',
            'company_niche' => 'nullable|string|max:255',
            'company_country' => 'nullable|string|max:100',
            'company_state' => 'nullable|string|max:100',
            'company_city' => 'nullable|string|max:100',
        ]);

        $lead->update($data);

        if ($request->wantsJson()) {
            return response()->json(['success' => true, 'lead' => $lead->fresh()]);
        }

        return redirect()->route('admin.leads.index');
    }

    public function destroy(Lead $lead)
    {
        // Check if lead is in final stage with full data - protect from deletion
        if ($this->isLeadLocked($lead)) {
            return request()->wantsJson()
                ? response()->json(['error' => 'Este Lead foi convertido em Cliente e não pode ser deletado'], 403)
                : redirect()->route('admin.leads.index')->with('error', 'Este Lead foi convertido em Cliente e não pode ser deletado');
        }

        $lead->delete();
        return redirect()->route('admin.leads.index');
    }

    public function move(Request $request, Lead $lead)
    {
        // Check if lead is in final stage with full data - protect from moving
        if ($this->isLeadLocked($lead)) {
            return response()->json(['error' => 'Este Lead foi convertido em Cliente e não pode ser movido'], 403);
        }

        $data = $request->validate([
            'stage_id' => 'required|exists:lead_stages,id'
        ]);
        $lead->update(['stage_id' => $data['stage_id']]);
        return response()->json(['success' => true, 'lead' => $lead->fresh('stage')]);
    }

    /**
     * Check if Lead is locked (full data filled = converted to customer)
     * Leads that have been converted cannot be edited, deleted, or moved
     */
    private function isLeadLocked(Lead $lead): bool
    {
        return $lead->full_data_filled && $lead->user_id && $lead->company_id;
    }

    /**
     * API: Check for duplicate company data (email/phone/document)
     * Only checks against companies and other leads company_* fields
     */
    public function checkCompanyDuplicates(Request $request)
    {
        $email = $request->input('company_email');
        $phone = $request->input('company_phone');
        $document = $request->input('company_document');
        $leadId = $request->input('lead_id'); // Current lead ID to exclude

        $emailCompany = null;
        $phoneCompany = null;
        $documentCompany = null;
        $emailLead = null;
        $phoneLead = null;
        $documentLead = null;

        // Check email in companies
        if (!empty($email)) {
            $emailCompany = \App\Models\Company::where('email', $email)->first();
        }

        // Check phone in companies
        if (!empty($phone)) {
            $phoneCompany = \App\Models\Company::where('phone', $phone)->first();
        }

        // Check document in companies
        if (!empty($document)) {
            $documentCompany = \App\Models\Company::where('document', $document)->first();
        }

        // Check email in leads company_email (exclude current lead)
        if (!empty($email) && !$emailCompany) {
            $emailLead = Lead::where('company_email', $email)
                ->when($leadId, fn($q) => $q->where('id', '!=', $leadId))
                ->first();
        }

        // Check phone in leads company_phone (exclude current lead)
        if (!empty($phone) && !$phoneCompany) {
            $phoneLead = Lead::where('company_phone', $phone)
                ->when($leadId, fn($q) => $q->where('id', '!=', $leadId))
                ->first();
        }

        // Check document in leads company_document (exclude current lead)
        if (!empty($document) && !$documentCompany) {
            $documentLead = Lead::where('company_document', $document)
                ->when($leadId, fn($q) => $q->where('id', '!=', $leadId))
                ->first();
        }

        // Format response
        $conflicts = [];

        if ($emailCompany) {
            $conflicts['company_email'] = [
                'type' => 'company',
                'id' => $emailCompany->id,
                'name' => $emailCompany->name,
                'email' => $emailCompany->email,
                'phone' => $emailCompany->phone,
                'document' => $emailCompany->document,
                'url' => url("/admin/companies/{$emailCompany->id}/view"),
            ];
        } elseif ($emailLead) {
            $conflicts['company_email'] = [
                'type' => 'lead',
                'id' => $emailLead->id,
                'name' => $emailLead->first_name . ' ' . $emailLead->last_name,
                'email' => $emailLead->company_email,
                'phone' => $emailLead->company_phone,
                'document' => $emailLead->company_document,
                'url' => url("/admin/leads/{$emailLead->id}/company"),
            ];
        }

        if ($phoneCompany) {
            $conflicts['company_phone'] = [
                'type' => 'company',
                'id' => $phoneCompany->id,
                'name' => $phoneCompany->name,
                'email' => $phoneCompany->email,
                'phone' => $phoneCompany->phone,
                'document' => $phoneCompany->document,
                'url' => url("/admin/companies/{$phoneCompany->id}/view"),
            ];
        } elseif ($phoneLead) {
            $conflicts['company_phone'] = [
                'type' => 'lead',
                'id' => $phoneLead->id,
                'name' => $phoneLead->first_name . ' ' . $phoneLead->last_name,
                'email' => $phoneLead->company_email,
                'phone' => $phoneLead->company_phone,
                'document' => $phoneLead->company_document,
                'url' => url("/admin/leads/{$phoneLead->id}/company"),
            ];
        }

        if ($documentCompany) {
            $conflicts['company_document'] = [
                'type' => 'company',
                'id' => $documentCompany->id,
                'name' => $documentCompany->name,
                'email' => $documentCompany->email,
                'phone' => $documentCompany->phone,
                'document' => $documentCompany->document,
                'url' => url("/admin/companies/{$documentCompany->id}/view"),
            ];
        } elseif ($documentLead) {
            $conflicts['company_document'] = [
                'type' => 'lead',
                'id' => $documentLead->id,
                'name' => $documentLead->first_name . ' ' . $documentLead->last_name,
                'email' => $documentLead->company_email,
                'phone' => $documentLead->company_phone,
                'document' => $documentLead->company_document,
                'url' => url("/admin/leads/{$documentLead->id}/company"),
            ];
        }

        if (!empty($conflicts)) {
            return response()->json(['conflicts' => $conflicts], 200);
        }

        return response()->json(['conflicts' => []], 200);
    }

    /**
     * API: Check for duplicate email/phone in Users, Companies, or Leads
     * Returns conflicts with URLs for viewing the conflicting record
     */
    public function checkDuplicates(Request $request)
    {
        $email = $request->input('email');
        $phone = $request->input('phone');
        $leadId = $request->input('lead_id'); // Current lead ID to exclude from check

        $emailUser = null;
        $phoneUser = null;
        $emailCompany = null;
        $phoneCompany = null;
        $emailLead = null;
        $phoneLead = null;

        // Check email in users
        if (!empty($email)) {
            $emailUser = \App\Models\User::where('email', $email)->first();
        }

        // Check phone in users
        if (!empty($phone)) {
            $phoneUser = \App\Models\User::where('phone', $phone)->first();
        }

        // Check email in companies
        if (!empty($email) && !$emailUser) {
            $emailCompany = \App\Models\Company::where('email', $email)->first();
        }

        // Check phone in companies
        if (!empty($phone) && !$phoneUser) {
            $phoneCompany = \App\Models\Company::where('phone', $phone)->first();
        }

        // Check email in leads (exclude current lead)
        if (!empty($email) && !$emailUser && !$emailCompany) {
            $emailLead = Lead::where('email', $email)
                ->when($leadId, fn($q) => $q->where('id', '!=', $leadId))
                ->first();
        }

        // Check phone in leads (exclude current lead)
        if (!empty($phone) && !$phoneUser && !$phoneCompany) {
            $phoneLead = Lead::where('phone', $phone)
                ->when($leadId, fn($q) => $q->where('id', '!=', $leadId))
                ->first();
        }

        // Format response
        $conflicts = [];

        if ($emailUser) {
            $conflicts['email'] = [
                'type' => 'user',
                'id' => $emailUser->id,
                'name' => $emailUser->first_name . ' ' . $emailUser->last_name,
                'email' => $emailUser->email,
                'phone' => $emailUser->phone,
                'url' => url("/admin/users/{$emailUser->id}/view"),
            ];
        } elseif ($emailCompany) {
            $conflicts['email'] = [
                'type' => 'company',
                'id' => $emailCompany->id,
                'name' => $emailCompany->name,
                'email' => $emailCompany->email,
                'phone' => $emailCompany->phone,
                'url' => url("/admin/companies/{$emailCompany->id}/view"),
            ];
        } elseif ($emailLead) {
            $conflicts['email'] = [
                'type' => 'lead',
                'id' => $emailLead->id,
                'name' => $emailLead->first_name . ' ' . $emailLead->last_name,
                'email' => $emailLead->email,
                'phone' => $emailLead->phone,
                'url' => url("/admin/leads/{$emailLead->id}/show"),
            ];
        }

        if ($phoneUser) {
            $conflicts['phone'] = [
                'type' => 'user',
                'id' => $phoneUser->id,
                'name' => $phoneUser->first_name . ' ' . $phoneUser->last_name,
                'email' => $phoneUser->email,
                'phone' => $phoneUser->phone,
                'url' => url("/admin/users/{$phoneUser->id}/view"),
            ];
        } elseif ($phoneCompany) {
            $conflicts['phone'] = [
                'type' => 'company',
                'id' => $phoneCompany->id,
                'name' => $phoneCompany->name,
                'email' => $phoneCompany->email,
                'phone' => $phoneCompany->phone,
                'url' => url("/admin/companies/{$phoneCompany->id}/view"),
            ];
        } elseif ($phoneLead) {
            $conflicts['phone'] = [
                'type' => 'lead',
                'id' => $phoneLead->id,
                'name' => $phoneLead->first_name . ' ' . $phoneLead->last_name,
                'email' => $phoneLead->email,
                'phone' => $phoneLead->phone,
                'url' => url("/admin/leads/{$phoneLead->id}/show"),
            ];
        }

        if (!empty($conflicts)) {
            return response()->json(['conflicts' => $conflicts], 200);
        }

        return response()->json(['conflicts' => []], 200);
    }

    public function quotes(Request $request, Lead $lead)
    {
        $request->validate([
            'q' => 'nullable|string|max:255',
            'status' => 'nullable|string',
            'type' => 'nullable|string',
            'dateStart' => 'nullable|date',
            'dateEnd' => 'nullable|date',
            'perPage' => 'nullable|integer|in:0,10,25,50,100,1000',
        ]);

        $filters = [
            'q' => $request->input('q'),
            'status' => $request->input('status'),
            'type' => $request->input('type'),
            'dateStart' => $request->input('dateStart'),
            'dateEnd' => $request->input('dateEnd'),
            'perPage' => (int) $request->input('perPage', 25),
        ];

        $query = $lead->estimates()->with(['estimateItems', 'lead']);

        // Search by id, hash, or note
        if ($filters['q']) {
            $q = $filters['q'];
            $query->where(function ($qb) use ($q) {
                $qb->where('id', 'like', "%{$q}%")
                    ->orWhere('hash', 'like', "%{$q}%")
                    ->orWhere('client_note', 'like', "%{$q}%")
                    ->orWhere('admin_note', 'like', "%{$q}%");
            });
        }

        // Filter by status
        if ($filters['status']) {
            $query->where('status', $filters['status']);
        }

        // Filter by type
        if ($filters['type']) {
            $query->where('type', $filters['type']);
        }

        // Filter by date range
        if ($filters['dateStart'] && $filters['dateEnd']) {
            $query->whereBetween('duedate', [$filters['dateStart'], $filters['dateEnd']]);
        }

        // Clone query AFTER filters for statistics
        $statsQuery = clone $query;

        $orderedQuery = $query->orderBy('duedate', 'desc');

        // Se perPage é 0 ou negativo, retorna todos os registros sem paginação
        if ($filters['perPage'] <= 0) {
            $estimatesCollection = $orderedQuery->get();

            $estimatesData = [
                'data' => collect($estimatesCollection)->map(function ($estimate) {
                    return [
                        'id' => $estimate->id,
                        'hash' => $estimate->hash,
                        'type' => $estimate->type,
                        'status' => $estimate->status,
                        'status_label' => $estimate->status,
                        'date' => $estimate->created_at,
                        'duedate' => $estimate->duedate,
                        'duedate_formatted' => $estimate->duedate 
                            ? \Carbon\Carbon::parse($estimate->duedate)->format('d/m/Y') 
                            : null,
                        'total' => $estimate->total,
                        'total_formatted' => 'R$ ' . number_format($estimate->total, 2, ',', '.'),
                        'client_note' => $estimate->client_note,
                        'admin_note' => $estimate->admin_note,
                    ];
                }),
                'meta' => [
                    'current_page' => 1,
                    'last_page' => 1,
                    'per_page' => $estimatesCollection->count(),
                    'total' => $estimatesCollection->count(),
                    'from' => 1,
                    'to' => $estimatesCollection->count(),
                ],
            ];
        } else {
            $paginatedEstimates = $orderedQuery->paginate($filters['perPage'], ['*'], 'page', max(1, (int) $request->input('page', 1)));

            $estimatesData = [
                'data' => collect($paginatedEstimates->items())->map(function ($estimate) {
                    return [
                        'id' => $estimate->id,
                        'hash' => $estimate->hash,
                        'type' => $estimate->type,
                        'status' => $estimate->status,
                        'status_label' => $estimate->status,
                        'date' => $estimate->created_at,
                        'duedate' => $estimate->duedate,
                        'duedate_formatted' => $estimate->duedate 
                            ? \Carbon\Carbon::parse($estimate->duedate)->format('d/m/Y') 
                            : null,
                        'total' => $estimate->total,
                        'total_formatted' => 'R$ ' . number_format($estimate->total, 2, ',', '.'),
                        'client_note' => $estimate->client_note,
                        'admin_note' => $estimate->admin_note,
                    ];
                }),
                'meta' => [
                    'current_page' => $paginatedEstimates->currentPage(),
                    'last_page' => $paginatedEstimates->lastPage(),
                    'per_page' => $paginatedEstimates->perPage(),
                    'total' => $paginatedEstimates->total(),
                    'from' => $paginatedEstimates->firstItem() ?? 0,
                    'to' => $paginatedEstimates->lastItem() ?? 0,
                ],
            ];
        }

        // Calculate statistics
        $allEstimates = $statsQuery->get();
        $statistics = [
            'total' => $allEstimates->count(),
            'pending' => $allEstimates->where('status', 'pending')->count(),
            'approved' => $allEstimates->where('status', 'accepted')->count(),
            'rejected' => $allEstimates->where('status', 'rejected')->count(),
            'total_value' => $allEstimates->sum('total'),
            'pending_value' => $allEstimates->where('status', 'pending')->sum('total'),
            'approved_value' => $allEstimates->where('status', 'accepted')->sum('total'),
        ];

        return Inertia::render('admin/leads/Quotes', [
            'lead' => $lead,
            'estimates' => $estimatesData,
            'statistics' => $statistics,
            'filters' => $filters,
        ]);
    }

    public function estimates(Request $request, Lead $lead)
    {
        $request->validate([
            'q' => 'nullable|string|max:255',
            'status' => 'nullable|string',
            'type' => 'nullable|string',
            'dateStart' => 'nullable|date',
            'dateEnd' => 'nullable|date',
            'perPage' => 'nullable|integer|in:0,10,25,50,100,1000',
        ]);

        $filters = [
            'q' => $request->input('q'),
            'status' => $request->input('status'),
            'type' => $request->input('type'),
            'dateStart' => $request->input('dateStart'),
            'dateEnd' => $request->input('dateEnd'),
            'perPage' => (int) $request->input('perPage', 25),
        ];

        $query = $lead->estimates()->with(['estimateItems', 'lead']);

        // Search by id, hash, or note
        if ($filters['q']) {
            $q = $filters['q'];
            $query->where(function ($qb) use ($q) {
                $qb->where('id', 'like', "%{$q}%")
                    ->orWhere('hash', 'like', "%{$q}%")
                    ->orWhere('client_note', 'like', "%{$q}%")
                    ->orWhere('admin_note', 'like', "%{$q}%");
            });
        }

        // Filter by status
        if ($filters['status']) {
            $query->where('status', $filters['status']);
        }

        // Filter by type
        if ($filters['type']) {
            $query->where('type', $filters['type']);
        }

        // Filter by date range
        if ($filters['dateStart'] && $filters['dateEnd']) {
            $query->whereBetween('duedate', [$filters['dateStart'], $filters['dateEnd']]);
        }

        // Clone query AFTER filters for statistics
        $statsQuery = clone $query;

        $orderedQuery = $query->orderBy('duedate', 'desc');

        // Se perPage é 0 ou negativo, retorna todos os registros sem paginação
        if ($filters['perPage'] <= 0) {
            $estimatesCollection = $orderedQuery->get();

            $estimatesData = [
                'data' => collect($estimatesCollection)->map(function ($estimate) {
                    return [
                        'id' => $estimate->id,
                        'hash' => $estimate->hash,
                        'type' => $estimate->type,
                        'status' => $estimate->status,
                        'status_label' => $estimate->status,
                        'date' => $estimate->created_at,
                        'duedate' => $estimate->duedate,
                        'duedate_formatted' => $estimate->duedate 
                            ? \Carbon\Carbon::parse($estimate->duedate)->format('d/m/Y') 
                            : null,
                        'total' => $estimate->total,
                        'total_formatted' => 'R$ ' . number_format($estimate->total, 2, ',', '.'),
                        'client_note' => $estimate->client_note,
                        'admin_note' => $estimate->admin_note,
                    ];
                }),
                'meta' => [
                    'current_page' => 1,
                    'last_page' => 1,
                    'per_page' => $estimatesCollection->count(),
                    'total' => $estimatesCollection->count(),
                    'from' => 1,
                    'to' => $estimatesCollection->count(),
                ],
            ];
        } else {
            $paginatedEstimates = $orderedQuery->paginate($filters['perPage'], ['*'], 'page', max(1, (int) $request->input('page', 1)));

            $estimatesData = [
                'data' => collect($paginatedEstimates->items())->map(function ($estimate) {
                    return [
                        'id' => $estimate->id,
                        'hash' => $estimate->hash,
                        'type' => $estimate->type,
                        'status' => $estimate->status,
                        'status_label' => $estimate->status,
                        'date' => $estimate->created_at,
                        'duedate' => $estimate->duedate,
                        'duedate_formatted' => $estimate->duedate 
                            ? \Carbon\Carbon::parse($estimate->duedate)->format('d/m/Y') 
                            : null,
                        'total' => $estimate->total,
                        'total_formatted' => 'R$ ' . number_format($estimate->total, 2, ',', '.'),
                        'client_note' => $estimate->client_note,
                        'admin_note' => $estimate->admin_note,
                    ];
                }),
                'meta' => [
                    'current_page' => $paginatedEstimates->currentPage(),
                    'last_page' => $paginatedEstimates->lastPage(),
                    'per_page' => $paginatedEstimates->perPage(),
                    'total' => $paginatedEstimates->total(),
                    'from' => $paginatedEstimates->firstItem() ?? 0,
                    'to' => $paginatedEstimates->lastItem() ?? 0,
                ],
            ];
        }

        // Calculate statistics
        $allEstimates = $statsQuery->get();
        $statistics = [
            'total' => $allEstimates->count(),
            'pending' => $allEstimates->where('status', 'pending')->count(),
            'approved' => $allEstimates->where('status', 'accepted')->count(),
            'rejected' => $allEstimates->where('status', 'rejected')->count(),
            'total_value' => $allEstimates->sum('total'),
            'pending_value' => $allEstimates->where('status', 'pending')->sum('total'),
            'approved_value' => $allEstimates->where('status', 'accepted')->sum('total'),
        ];

        return Inertia::render('admin/leads/Estimates', [
            'lead' => $lead,
            'estimates' => $estimatesData,
            'statistics' => $statistics,
            'filters' => $filters,
        ]);
    }

    public function reminders(Lead $lead)
    {
        $reminders = $lead->reminders()->orderBy('reminder_datetime', 'desc')->get();
        
        return Inertia::render('admin/leads/Reminders', [
            'lead' => $lead,
            'reminders' => $reminders,
        ]);
    }

    public function historical(Lead $lead)
    {
        $events = [];

        // Collect notes
        $notes = $lead->notes()
            ->select('id', 'description', 'created_at', 'updated_at', 'user_id')
            ->with('user')
            ->get();
        
        foreach ($notes as $note) {
            $events[] = [
                'type' => 'note',
                'id' => $note->id,
                'title' => 'Nota adicionada',
                'description' => $note->description,
                'timestamp' => $note->created_at,
                'user' => $note->user ? $note->user->first_name . ' ' . $note->user->last_name : 'Desconhecido',
            ];
        }

        // Collect reminders
        $reminders = $lead->reminders()
            ->select('id', 'description', 'reminder_datetime', 'created_at', 'user_id', 'sent')
            ->with('user')
            ->get();
        
        foreach ($reminders as $reminder) {
            $events[] = [
                'type' => 'reminder',
                'id' => $reminder->id,
                'title' => 'Lembrete criado',
                'description' => $reminder->description,
                'timestamp' => $reminder->created_at,
                'reminder_datetime' => $reminder->reminder_datetime,
                'sent' => $reminder->sent,
                'user' => $reminder->user ? $reminder->user->first_name . ' ' . $reminder->user->last_name : 'Desconhecido',
            ];
        }

        // Collect estimates
        $estimates = $lead->estimates()
            ->select('id', 'hash', 'date', 'duedate', 'total', 'status', 'created_at', 'user_id')
            ->with('user')
            ->get();
        
        foreach ($estimates as $estimate) {
            $events[] = [
                'type' => 'estimate',
                'id' => $estimate->id,
                'title' => 'Orçamento criado',
                'description' => 'Orçamento #' . $estimate->hash,
                'timestamp' => $estimate->created_at,
                'hash' => $estimate->hash,
                'duedate' => $estimate->duedate,
                'total' => $estimate->total,
                'status' => $estimate->status,
                'user' => $estimate->user ? $estimate->user->first_name . ' ' . $estimate->user->last_name : 'Desconhecido',
            ];
        }

        // Collect lead status changes from activity log if available
        $activities = \App\Models\ActivityLog::where('model_type', 'App\\Models\\Lead')
            ->where('model_id', $lead->id)
            ->select('id', 'action', 'description', 'category', 'created_at', 'user_id')
            ->with('user')
            ->get();
        
        foreach ($activities as $activity) {
            // Avoid duplicates - only add significant changes
            if (in_array($activity->category, ['lead_status', 'lead_update', 'lead_created'])) {
                $events[] = [
                    'type' => 'activity',
                    'id' => $activity->id,
                    'title' => $activity->description ?? ucfirst(str_replace('_', ' ', $activity->action)),
                    'description' => $activity->description,
                    'timestamp' => $activity->created_at,
                    'category' => $activity->category,
                    'action' => $activity->action,
                    'user' => $activity->user ? $activity->user->first_name . ' ' . $activity->user->last_name : 'Sistema',
                ];
            }
        }

        // Sort by timestamp descending (most recent first)
        usort($events, function ($a, $b) {
            return $b['timestamp'] <=> $a['timestamp'];
        });

        return Inertia::render('admin/leads/Historical', [
            'lead' => $lead,
            'events' => $events,
        ]);
    }

    public function storeReminder(Request $request, Lead $lead)
    {
        $validated = $request->validate([
            'description' => 'required|string|max:1000',
            'reminder_datetime' => 'required|date_format:Y-m-d\TH:i',
            'sent' => 'boolean',
        ]);

        $reminder = $lead->reminders()->create([
            'description' => $validated['description'],
            'reminder_datetime' => $validated['reminder_datetime'],
            'sent' => $validated['sent'] ?? false,
            'user_id' => auth()->id(),
        ]);

        return back();
    }

    public function destroyReminder(\App\Models\Reminder $reminder)
    {
        $this->authorize('delete', $reminder);
        
        $reminder->delete();

        return redirect()->back();
    }

    public function editReminder(\App\Models\Reminder $reminder)
    {
        $this->authorize('view', $reminder);

        return inertia('admin/reminders/Edit', [
            'reminder' => $reminder,
            'lead' => $reminder->lead,
        ]);
    }

    public function updateReminder(Request $request, \App\Models\Reminder $reminder)
    {
        $this->authorize('update', $reminder);

        // Não permite edição se já foi notificado
        if ($reminder->sent) {
            return back()->withErrors(['sent' => 'Este lembrete já foi notificado e não pode ser editado.']);
        }

        $validated = $request->validate([
            'description' => 'required|string|max:1000',
            'reminder_datetime' => 'required|date_format:Y-m-d\TH:i',
        ]);

        $reminder->update([
            'description' => $validated['description'],
            'reminder_datetime' => $validated['reminder_datetime'],
        ]);

        return back();
    }

    /**
     * View lead notes
     */
    public function notes(Lead $lead)
    {
        $notes = $lead->notes()->with('task')->orderBy('created_at', 'desc')->get();
        
        // Get available tasks - assume tasks are associated through company
        $tasks = [];
        if ($lead->company_id) {
            $tasks = Task::where('company_id', $lead->company_id)
                ->select('id', 'title')
                ->orderBy('created_at', 'desc')
                ->limit(50)
                ->get();
        }
        
        return Inertia::render('admin/leads/Notes', [
            'lead' => $lead,
            'notes' => $notes,
            'availableTasks' => $tasks,
        ]);
    }

    /**
     * Store a new note for the lead
     */
    public function storeNote(Request $request, Lead $lead)
    {
        $validated = $request->validate([
            'description' => 'required|string|max:5000',
            'task_id' => 'nullable|exists:tasks,id',
        ]);

        $note = $lead->notes()->create([
            'description' => $validated['description'],
            'task_id' => $validated['task_id'] ?? null,
            'user_id' => auth()->id(),
        ]);

        return back();
    }

    /**
     * Edit note page
     */
    public function editNote(Note $note)
    {
        $this->authorize('update', $note);

        $lead = $note->lead;

        return Inertia::render('admin/leads/EditNote', [
            'lead' => $lead,
            'note' => $note,
        ]);
    }

    /**
     * Update a note
     */
    public function updateNote(Request $request, Note $note)
    {
        $this->authorize('update', $note);

        $validated = $request->validate([
            'description' => 'required|string|max:5000',
        ]);

        $note->update([
            'description' => $validated['description'],
        ]);

        return back();
    }

    /**
     * Delete a note
     */
    public function destroyNote(Note $note)
    {
        $this->authorize('delete', $note);
        
        $note->delete();

        return redirect()->back();
    }
}

