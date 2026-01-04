<?php

namespace App\Http\Controllers\Admin;

use Inertia\Inertia;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Taxa;

class TaxaController extends Controller
{
    public function index()
    {
        return Inertia::render('admin/settings/taxa/index');
    }

    public function listJson()
    {
        $items = Taxa::orderBy('title')->get();
        return response()->json($items);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'idempotency_key' => 'nullable|string|max:255',
            'title' => 'required|string|max:191',
            'type' => 'required|string',
            'value' => 'required|numeric',
        ]);

        // Check for idempotency
        if (!empty($data['idempotency_key'])) {
            $existing = Taxa::where('idempotency_key', $data['idempotency_key'])->first();
            if ($existing) {
                return response()->json($existing, 201);
            }
        }

        // Set lock timestamp
        $data['idempotency_lock_at'] = now();

        $tax = Taxa::create($data);
        return response()->json($tax, 201);
    }

    public function update(Request $request, Taxa $taxa)
    {
        $data = $request->validate([
            'title' => 'required|string|max:191',
            'type' => 'required|string',
            'value' => 'required|numeric',
        ]);

        try {
            $taxa->update($data);
            return response()->json($taxa);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Erro ao atualizar taxa'], 400);
        }
    }

    public function destroy(Taxa $taxa)
    {
        try {
            $taxa->delete();
            return response()->json(['success' => true]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Não foi possível excluir'], 400);
        }
    }


}

