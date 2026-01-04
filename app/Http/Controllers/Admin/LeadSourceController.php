<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\LeadSource;
use Inertia\Inertia;

class LeadSourceController extends Controller
{
    public function index()
    {
        $sources = LeadSource::orderBy('position')->get();
        return Inertia::render('admin/leads/Sources', [ 'sources' => $sources ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'idempotency_key' => 'nullable|string|max:255',
        ]);
        
        // Check for idempotent duplicate
        if (!empty($data['idempotency_key'])) {
            $existingSource = LeadSource::where('idempotency_key', $data['idempotency_key'])->first();
            if ($existingSource) {
                // Return the existing source instead of creating a duplicate
                return $request->wantsJson()
                    ? response()->json(['success' => true, 'source' => $existingSource], 201)
                    : redirect()->back()->with('success', 'Fonte criada');
            }
        }
        
        $max = LeadSource::max('position') ?? 0;
        $source = LeadSource::create([
            'name' => $data['name'],
            'position' => $max + 1,
            'idempotency_key' => $data['idempotency_key'] ?? null,
            'idempotency_lock_at' => !empty($data['idempotency_key']) ? now() : null,
        ]);
        return $request->wantsJson()
            ? response()->json(['success' => true, 'source' => $source], 201)
            : redirect()->back()->with('success', 'Fonte criada');
    }

    public function update(Request $request, LeadSource $source)
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'position' => 'nullable|integer|min:1'
        ]);
        if (isset($data['position'])) {
            $source->position = $data['position'];
        }
        $source->name = $data['name'];
        $source->save();
        return $request->wantsJson()
            ? response()->json(['success' => true, 'source' => $source])
            : redirect()->back()->with('success', 'Fonte atualizada');
    }

    public function destroy(LeadSource $source)
    {
        // Prevent deleting if leads exist in source (simple safeguard)
        if ($source->leads()->count() > 0) {
            return request()->wantsJson()
                ? response()->json(['success' => false, 'message' => 'Remova os leads desta fonte primeiro.'], 422)
                : redirect()->back()->with('error', 'Remova os leads desta fonte primeiro.');
        }
        $source->delete();
        return request()->wantsJson()
            ? response()->json(['success' => true])
            : redirect()->back()->with('success', 'Fonte removida');
    }

    public function reorder(Request $request)
    {
        $data = $request->validate([
            'sources' => 'required|array',
            'sources.*.id' => 'required|exists:lead_sources,id',
            'sources.*.position' => 'required|integer|min:1'
        ]);
        foreach ($data['sources'] as $s) {
            LeadSource::where('id', $s['id'])->update(['position' => $s['position']]);
        }
        return response()->json(['success' => true]);
    }
}
