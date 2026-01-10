<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Models\Lead;
use App\Models\LeadStage;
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
            $q->orderBy('created_at', 'desc');
        }])->orderBy('position')->get();
        return Inertia::render('admin/leads/Kanban', [
            'stages' => $stages,
        ]);
    }

    public function store(StoreLeadRequest $request)
    {
        $data = $request->validated();

        $lead = Lead::create($data);

        return redirect()->route('admin.leads.index');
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
            'first_name' => 'sometimes|required|string|max:120',
            'last_name' => 'nullable|string|max:120',
            'email' => 'nullable|email|max:190',
            'phone' => 'nullable|string|max:50',
            'stage_id' => 'sometimes|required|exists:lead_stages,id',
        ]);

        $lead->update($data);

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
}
