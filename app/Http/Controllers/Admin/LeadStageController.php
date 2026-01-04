<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\LeadStage;
use Inertia\Inertia;

class LeadStageController extends Controller
{
    public function index()
    {
        $stages = LeadStage::orderBy('position')->get();
        return Inertia::render('admin/leads/Stages', [ 'stages' => $stages ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'idempotency_key' => 'nullable|string|max:255',
        ]);
        
        // Check for idempotent duplicate
        if (!empty($data['idempotency_key'])) {
            $existingStage = LeadStage::where('idempotency_key', $data['idempotency_key'])->first();
            if ($existingStage) {
                // Return the existing stage instead of creating a duplicate
                return $request->wantsJson()
                    ? response()->json(['success' => true, 'stage' => $existingStage], 201)
                    : redirect()->back()->with('success', 'Etapa criada');
            }
        }
        
        $max = LeadStage::max('position') ?? 0;
        $stage = LeadStage::create([
            'name' => $data['name'],
            'position' => $max + 1,
            'idempotency_key' => $data['idempotency_key'] ?? null,
            'idempotency_lock_at' => !empty($data['idempotency_key']) ? now() : null,
        ]);
        return $request->wantsJson()
            ? response()->json(['success' => true, 'stage' => $stage], 201)
            : redirect()->back()->with('success', 'Etapa criada');
    }

    public function update(Request $request, LeadStage $stage)
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'position' => 'nullable|integer|min:1'
        ]);
        if (isset($data['position'])) {
            $stage->position = $data['position'];
        }
        $stage->name = $data['name'];
        $stage->save();
        return $request->wantsJson()
            ? response()->json(['success' => true, 'stage' => $stage])
            : redirect()->back()->with('success', 'Etapa atualizada');
    }

    public function destroy(LeadStage $stage)
    {
        // Prevent deleting if leads exist in stage (simple safeguard)
        if ($stage->leads()->count() > 0) {
            return request()->wantsJson()
                ? response()->json(['success' => false, 'message' => 'Remova os leads desta etapa primeiro.'], 422)
                : redirect()->back()->with('error', 'Remova os leads desta etapa primeiro.');
        }
        $stage->delete();
        return request()->wantsJson()
            ? response()->json(['success' => true])
            : redirect()->back()->with('success', 'Etapa removida');
    }

    public function reorder(Request $request)
    {
        $data = $request->validate([
            'stages' => 'required|array',
            'stages.*.id' => 'required|exists:lead_stages,id',
            'stages.*.position' => 'required|integer|min:1'
        ]);
        foreach ($data['stages'] as $s) {
            LeadStage::where('id', $s['id'])->update(['position' => $s['position']]);
        }
        return response()->json(['success' => true]);
    }
}
