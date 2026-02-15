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
use App\Services\LeadConversionService;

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

    public function show(Lead $lead, Request $request)
    {
        // Return JSON if requested (for API calls)
        if ($request->expectsJson() || $request->wantsJson() || $request->header('Accept') === 'application/json') {
            return response()->json([
                'id' => $lead->id,
                'first_name' => $lead->first_name,
                'last_name' => $lead->last_name,
                'email' => $lead->email,
                'phone' => $lead->phone,
                'company_id' => $lead->company_id,
                'company_name' => $lead->company_name,
                'company_document' => $lead->company_document,
                'company_email' => $lead->company_email,
                'company_phone' => $lead->company_phone,
                'stage_id' => $lead->stage_id,
                'source_id' => $lead->source_id,
            ]);
        }

        $stages = LeadStage::orderBy('position')->get();
        $sources = \App\Models\LeadSource::orderBy('position')->get();
        $invoices = $lead->invoices()->where('status', 'paid')->get(['id', 'total', 'status']);
        return Inertia::render('admin/leads/Show', [
            'lead' => $lead,
            'stages' => $stages,
            'sources' => $sources,
            'invoices' => $invoices,
        ]);
    }

    public function company(Lead $lead)
    {
        $invoices = $lead->invoices()->where('status', 'paid')->get(['id', 'total', 'status']);
        return Inertia::render('admin/leads/Company', [
            'lead' => $lead,
            'invoices' => $invoices,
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
        // Use the policy to check if update is allowed
        if ($lead->isConverted()) {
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
            'lead_cost' => 'nullable|numeric|min:0',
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
        // Check if lead is converted - protect from deletion
        if ($lead->isConverted()) {
            return request()->wantsJson()
                ? response()->json(['error' => 'Este Lead foi convertido em Cliente e não pode ser deletado'], 403)
                : redirect()->route('admin.leads.index')->with('error', 'Este Lead foi convertido em Cliente e não pode ser deletado');
        }

        $lead->delete();
        
        // Return JSON response for Inertia requests
        if (request()->wantsJson()) {
            return response()->json(['message' => 'Lead deletado com sucesso!'], 200);
        }
        
        return redirect()->route('admin.leads.index');
    }

    public function move(Request $request, Lead $lead)
    {
        // Check if lead is converted - protect from moving
        if ($lead->isConverted()) {
            return response()->json(['error' => 'Este Lead foi convertido em Cliente e não pode ser movido'], 403);
        }

        $data = $request->validate([
            'stage_id' => 'required|exists:lead_stages,id'
        ]);
        
        // Validate that the new stage is not "Cliente" (only converted leads can be in that stage)
        $newStage = LeadStage::find($data['stage_id']);
        if ($newStage && strtolower($newStage->name) === 'cliente') {
            return response()->json(['error' => 'Apenas leads convertidos podem ser movidos para a etapa "Cliente"'], 403);
        }
        
        $lead->update(['stage_id' => $data['stage_id']]);
        return response()->json(['success' => true, 'lead' => $lead->fresh('stage')]);
    }

    /**
     * Check if Lead is locked (converted to customer)
     * @deprecated Use Lead::isConverted() instead
     */
    private function isLeadLocked(Lead $lead): bool
    {
        return $lead->isConverted();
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
            'invoices' => $lead->invoices()->where('status', 'paid')->get(['id', 'total', 'status']),
        ]);
    }

    public function invoices(Request $request, Lead $lead)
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

        $query = $lead->invoices()->with(['items', 'lead']);

        // Search by id, hash, or note
        if ($filters['q']) {
            $q = $filters['q'];
            $query->where(function ($qb) use ($q) {
                $qb->where('id', 'like', "%{$q}%")
                    ->orWhere('hash', 'like', "%{$q}%")
                    ->orWhere('clientnote', 'like', "%{$q}%")
                    ->orWhere('adminnote', 'like', "%{$q}%");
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
            $invoicesCollection = $orderedQuery->get();

            $invoicesData = [
                'data' => collect($invoicesCollection)->map(function ($invoice) {
                    return [
                        'id' => $invoice->id,
                        'hash' => $invoice->hash,
                        'type' => $invoice->type,
                        'status' => $invoice->status,
                        'status_label' => $invoice->status,
                        'date' => $invoice->created_at,
                        'duedate' => $invoice->duedate,
                        'duedate_formatted' => $invoice->duedate 
                            ? \Carbon\Carbon::parse($invoice->duedate)->format('d/m/Y') 
                            : null,
                        'total' => $invoice->total,
                        'total_formatted' => 'R$ ' . number_format($invoice->total, 2, ',', '.'),
                        'clientnote' => $invoice->clientnote,
                        'adminnote' => $invoice->adminnote,
                    ];
                }),
                'meta' => [
                    'current_page' => 1,
                    'last_page' => 1,
                    'per_page' => $invoicesCollection->count(),
                    'total' => $invoicesCollection->count(),
                    'from' => 1,
                    'to' => $invoicesCollection->count(),
                ],
            ];
        } else {
            $paginatedInvoices = $orderedQuery->paginate($filters['perPage'], ['*'], 'page', max(1, (int) $request->input('page', 1)));

            $invoicesData = [
                'data' => collect($paginatedInvoices->items())->map(function ($invoice) {
                    return [
                        'id' => $invoice->id,
                        'hash' => $invoice->hash,
                        'type' => $invoice->type,
                        'status' => $invoice->status,
                        'status_label' => $invoice->status,
                        'date' => $invoice->created_at,
                        'duedate' => $invoice->duedate,
                        'duedate_formatted' => $invoice->duedate 
                            ? \Carbon\Carbon::parse($invoice->duedate)->format('d/m/Y') 
                            : null,
                        'total' => $invoice->total,
                        'total_formatted' => 'R$ ' . number_format($invoice->total, 2, ',', '.'),
                        'clientnote' => $invoice->clientnote,
                        'adminnote' => $invoice->adminnote,
                    ];
                }),
                'meta' => [
                    'current_page' => $paginatedInvoices->currentPage(),
                    'last_page' => $paginatedInvoices->lastPage(),
                    'per_page' => $paginatedInvoices->perPage(),
                    'total' => $paginatedInvoices->total(),
                    'from' => $paginatedInvoices->firstItem() ?? 0,
                    'to' => $paginatedInvoices->lastItem() ?? 0,
                ],
            ];
        }

        // Calculate statistics
        $allInvoices = $statsQuery->get();
        $statistics = [
            'total' => $allInvoices->count(),
            'pending' => $allInvoices->where('status', 'pending')->count(),
            'approved' => $allInvoices->where('status', 'accepted')->count(),
            'rejected' => $allInvoices->where('status', 'rejected')->count(),
            'total_value' => $allInvoices->sum('total'),
            'pending_value' => $allInvoices->where('status', 'pending')->sum('total'),
            'approved_value' => $allInvoices->where('status', 'accepted')->sum('total'),
        ];

        return Inertia::render('admin/leads/Invoices', [
            'lead' => $lead,
            'invoices' => $invoicesData,
            'statistics' => $statistics,
            'filters' => $filters,
        ]);
    }

    public function reminders(Lead $lead)
    {
        $reminders = $lead->reminders()->orderBy('reminder_datetime', 'desc')->get();
        $invoices = $lead->invoices()->where('status', 'paid')->get(['id', 'total', 'status']);
        
        return Inertia::render('admin/leads/Reminders', [
            'lead' => $lead,
            'reminders' => $reminders,
            'invoices' => $invoices,
        ]);
    }

    public function historical(Lead $lead)
    {
        $events = [];

        // Collect ALL activities from the activity log for this lead
        $activities = \App\Models\ActivityLog::where('lead_id', $lead->id)
            ->select('id', 'action', 'description', 'category', 'created_at', 'user_id', 'user_name', 'model_type', 'model_id')
            ->with(['user', 'changes'])
            ->orderBy('created_at', 'desc')
            ->get();
        
        // Collect reminder IDs to fetch reminder datetimes in bulk
        $reminderIds = $activities
            ->where('category', 'reminder')
            ->pluck('model_id')
            ->unique()
            ->toArray();
        
        $reminders = [];
        if (!empty($reminderIds)) {
            $reminders = \App\Models\Reminder::whereIn('id', $reminderIds)
                ->select('id', 'reminder_datetime', 'sent')
                ->get()
                ->keyBy('id')
                ->toArray();
        }
        
        foreach ($activities as $activity) {
            $userName = $activity->user ? $activity->user->first_name . ' ' . $activity->user->last_name : ($activity->user_name ?? 'Sistema');
            
            // Map category to type and icon
            $type = match($activity->category) {
                'note' => 'note',
                'reminder' => 'reminder',
                'estimate' => 'estimate',
                'invoice' => 'invoice',
                'lead' => 'activity',
                'company' => 'activity',
                default => 'activity'
            };

            $title = match($activity->action) {
                'created' => 'Criado',
                'updated' => 'Atualizado',
                'deleted' => 'Deletado',
                'status_changed' => 
                    $activity->changes && count($activity->changes) > 0 && isset($activity->changes[0]->new_value) 
                    ? match(strtolower($activity->changes[0]->new_value)) {
                        'accepted' => 'Aceito',
                        'rejected' => 'Rejeitado',
                        'pending' => 'Pendente',
                        'draft' => 'Rascunho',
                        'approved' => 'Aprovado',
                        'paid' => 'Pago',
                        'unpaid' => 'Não Pago',
                        'overdue' => 'Vencido',
                        default => ucfirst($activity->changes[0]->new_value)
                    }
                    : 'Status Alterado',
                default => ucfirst($activity->action)
            };

            // Format title based on category
            if ($activity->category) {
                $categoryLabel = match($activity->category) {
                    'note' => 'Nota',
                    'reminder' => 'Lembrete',
                    'estimate' => 'Orçamento',
                    'invoice' => 'Fatura',
                    'lead' => 'Lead',
                    'company' => 'Empresa',
                    default => ucfirst($activity->category)
                };
                $title = "$categoryLabel - $title";
            }

            // Format description with changes if this is an update (not status_changed)
            $description = $activity->description;
            if ($activity->action === 'updated' && $activity->changes && count($activity->changes) > 0) {
                $changesList = [];
                foreach ($activity->changes as $change) {
                    $fieldName = $change->field_name ?? 'Campo';
                    $oldValue = $change->old_value ?? '';
                    $newValue = $change->new_value ?? '';
                    
                    // Translate status values to Portuguese
                    if (strtolower($fieldName) === 'status') {
                        $statusTranslations = [
                            'pending' => 'Pendente',
                            'accepted' => 'Aceito',
                            'rejected' => 'Rejeitado',
                            'draft' => 'Rascunho',
                            'approved' => 'Aprovado',
                            'paid' => 'Pago',
                            'unpaid' => 'Não Pago',
                            'overdue' => 'Vencido',
                        ];
                        $oldValue = $statusTranslations[strtolower($oldValue)] ?? $oldValue;
                        $newValue = $statusTranslations[strtolower($newValue)] ?? $newValue;
                    }
                    
                    // Format: "Field alterado:\nAntes: oldValue\nDepois: newValue"
                    $changesList[] = "$fieldName alterado:\nAntes: $oldValue\nDepois: $newValue";
                }
                if (!empty($changesList)) {
                    $description = implode("\n\n", $changesList);
                }
            }

            $event = [
                'type' => $type,
                'id' => $activity->id,
                'title' => $title,
                'description' => $description,
                'timestamp' => $activity->created_at,
                'category' => $activity->category,
                'action' => $activity->action,
                'user' => $userName,
                'model_type' => $activity->model_type,
                'model_id' => $activity->model_id,
            ];
            
            // Add reminder_datetime and sent flag if this is a reminder event
            if ($activity->category === 'reminder' && isset($reminders[$activity->model_id])) {
                $event['reminder_datetime'] = $reminders[$activity->model_id]['reminder_datetime'];
                $event['sent'] = $reminders[$activity->model_id]['sent'];
            }

            $events[] = $event;
        }

        return Inertia::render('admin/leads/Historical', [
            'lead' => $lead,
            'events' => $events,
            'invoices' => $lead->invoices()->where('status', 'paid')->get(['id', 'total', 'status']),
        ]);
    }

    public function storeReminder(Request $request, Lead $lead)
    {
        // 🔐 PROTEÇÃO CONTRA DUPLICIDADE: Validar idempotency_key
        $idempotency_key = $request->input('idempotency_key');
        if ($idempotency_key) {
            $cache_key = "reminder_create_{$lead->id}_{$idempotency_key}";
            if (\Illuminate\Support\Facades\Cache::has($cache_key)) {
                // Solicitação duplicada - retorna sucesso para parecer normal
                $reminders = $lead->reminders()->orderBy('reminder_datetime', 'desc')->get();
                return Inertia::render('admin/leads/Reminders', [
                    'lead' => $lead,
                    'reminders' => $reminders,
                ]);
            }
            // Marca como processado por 1 hora
            \Illuminate\Support\Facades\Cache::put($cache_key, true, 3600);
        }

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

        // Retornar com os reminders atualizados
        $reminders = $lead->reminders()->orderBy('reminder_datetime', 'desc')->get();
        
        return Inertia::render('admin/leads/Reminders', [
            'lead' => $lead,
            'reminders' => $reminders,
        ]);
    }

    public function destroyReminder(\App\Models\Reminder $reminder)
    {
        $this->authorize('delete', $reminder);
        
        // 🔐 PROTEÇÃO CONTRA DUPLICIDADE: Validar idempotency_key
        $request = request();
        $idempotency_key = $request->input('idempotency_key');
        if ($idempotency_key) {
            $cache_key = "reminder_delete_{$reminder->id}_{$idempotency_key}";
            if (\Illuminate\Support\Facades\Cache::has($cache_key)) {
                // Solicitação duplicada - retorna sucesso
                return response()->json(['success' => true, 'message' => 'Lembrete deletado com sucesso!']);
            }
            // Marca como processado por 1 hora
            \Illuminate\Support\Facades\Cache::put($cache_key, true, 3600);
        }
        
        $reminder->delete();

        // Retornar resposta simples para o Inertia redirecionar
        return response()->json(['success' => true, 'message' => 'Lembrete deletado com sucesso!']);
    }

    public function editReminder(\App\Models\Reminder $reminder)
    {
        $this->authorize('view', $reminder);

        return inertia('admin/reminders/Edit', [
            'reminder' => $reminder,
            'lead' => $reminder->lead,
            'company' => $reminder->company,
        ]);
    }

    public function updateReminder(Request $request, \App\Models\Reminder $reminder)
    {
        $this->authorize('update', $reminder);

        $validated = $request->validate([
            'description' => 'required|string|max:1000',
            'reminder_datetime' => 'required|date_format:Y-m-d\TH:i',
            'sent' => 'nullable|boolean',
        ]);

        $isSendingMark = $request->input('sent') === true || $request->input('sent') === 'true';

        // Se está marcando como lembrado, valide a idempotência
        if ($isSendingMark && !$reminder->sent) {
            $idempotency_key = $request->input('idempotency_key');
            if ($idempotency_key) {
                $cache_key = "reminder_mark_{$reminder->id}_{$idempotency_key}";
                if (\Illuminate\Support\Facades\Cache::has($cache_key)) {
                    // Solicitação duplicada - retorna sucesso
                    return back();
                }
                // Marca como processado por 1 hora
                \Illuminate\Support\Facades\Cache::put($cache_key, true, 3600);
            }
        } else {
            // Não permite edição de conteúdo se já foi notificado
            if ($reminder->sent) {
                return back()->withErrors(['sent' => 'Este lembrete já foi notificado e não pode ser editado.']);
            }
        }

        $update_data = [
            'description' => $validated['description'],
            'reminder_datetime' => $validated['reminder_datetime'],
        ];

        // Se está marcando como lembrado, adiciona ao update
        if ($isSendingMark) {
            $update_data['sent'] = true;
        }

        $reminder->update($update_data);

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
        
        $invoices = $lead->invoices()->where('status', 'paid')->get(['id', 'total', 'status']);
        
        return Inertia::render('admin/leads/Notes', [
            'lead' => $lead,
            'notes' => $notes,
            'availableTasks' => $tasks,
            'invoices' => $invoices,
        ]);
    }

    /**
     * Store a new note for the lead
     */
    public function storeNote(Request $request, Lead $lead)
    {
        // 🔐 PROTEÇÃO CONTRA DUPLICIDADE: Validar idempotency_key
        $idempotency_key = $request->input('idempotency_key');
        if ($idempotency_key) {
            $cache_key = "note_create_{$lead->id}_{$idempotency_key}";
            if (\Illuminate\Support\Facades\Cache::has($cache_key)) {
                // Solicitação duplicada - retorna sucesso para parecer normal
                $notes = $lead->notes()->with('task')->orderBy('created_at', 'desc')->get();
                return Inertia::render('admin/leads/Notes', [
                    'lead' => $lead,
                    'notes' => $notes,
                ]);
            }
            // Marca como processado por 1 hora
            \Illuminate\Support\Facades\Cache::put($cache_key, true, 3600);
        }

        $validated = $request->validate([
            'description' => 'required|string|max:5000',
            'task_id' => 'nullable|exists:tasks,id',
        ]);

        $note = $lead->notes()->create([
            'description' => $validated['description'],
            'task_id' => $validated['task_id'] ?? null,
            'user_id' => auth()->id(),
        ]);

        // Retornar com as notas atualizadas
        $notes = $lead->notes()->with('task')->orderBy('created_at', 'desc')->get();
        
        return Inertia::render('admin/leads/Notes', [
            'lead' => $lead,
            'notes' => $notes,
        ]);
    }

    /**
     * Edit note page
     */
    public function editNote(Note $note)
    {
        $this->authorize('update', $note);

        $lead = $note->lead;
        $company = $note->company;

        return Inertia::render('admin/notes/EditNote', [
            'lead' => $lead,
            'company' => $company,
            'note' => $note,
        ]);
    }

    /**
     * Update a note
     */
    public function updateNote(Request $request, Note $note)
    {
        $this->authorize('update', $note);

        // 🔐 PROTEÇÃO CONTRA DUPLICIDADE: Validar idempotency_key
        $idempotency_key = $request->input('idempotency_key');
        if ($idempotency_key) {
            $cache_key = "note_update_{$note->id}_{$idempotency_key}";
            if (\Illuminate\Support\Facades\Cache::has($cache_key)) {
                // Solicitação duplicada - retorna sucesso para parecer normal
                return back();
            }
            // Marca como processado por 1 hora
            \Illuminate\Support\Facades\Cache::put($cache_key, true, 3600);
        }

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

        // 🔐 PROTEÇÃO CONTRA DUPLICIDADE: Validar idempotency_key
        $request = request();
        $idempotency_key = $request->input('idempotency_key');
        if ($idempotency_key) {
            $cache_key = "note_delete_{$note->id}_{$idempotency_key}";
            if (\Illuminate\Support\Facades\Cache::has($cache_key)) {
                // Solicitação duplicada - retorna sucesso
                return response()->json(['success' => true, 'message' => 'Nota deletada com sucesso!']);
            }
            // Marca como processado por 1 hora
            \Illuminate\Support\Facades\Cache::put($cache_key, true, 3600);
        }
        
        $note->delete();

        // Retornar resposta simples para o Inertia redirecionar
        return response()->json(['success' => true, 'message' => 'Nota deletada com sucesso!']);
    }

    /**
     * Convert a lead to customer (manual trigger)
     * This endpoint allows manual conversion of eligible leads
     */
    public function convert(Request $request, Lead $lead, LeadConversionService $conversionService)
    {
        // Check if the lead is eligible for conversion
        if (!$conversionService->isConvertedLead($lead)) {
            return $request->wantsJson()
                ? response()->json([
                    'error' => 'Este lead não atende aos requisitos para conversão. Verifique se possui empresa vinculada e fatura paga.'
                ], 422)
                : back()->with('error', 'Este lead não atende aos requisitos para conversão.');
        }

        try {
            // Perform the conversion
            $conversionService->convertLead($lead);

            $message = 'Lead convertido com sucesso em cliente!';
            
            if ($request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => $message,
                    'lead' => $lead->fresh(['stage', 'company'])
                ]);
            }

            return redirect()->route('admin.leads.show', $lead)->with('success', $message);
        } catch (\Exception $e) {
            \Log::error('Error converting lead: ' . $e->getMessage());
            
            $errorMessage = 'Erro ao converter o lead. Tente novamente.';
            
            if ($request->wantsJson()) {
                return response()->json([
                    'error' => $errorMessage
                ], 500);
            }

            return back()->with('error', $errorMessage);
        }
    }
}
