<?php

namespace App\Http\Controllers\Admin;

use Inertia\Inertia;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\ServiceArtModel;

class ServiceArtModelController extends Controller
{
    public function index()
    {
        return Inertia::render('admin/settings/service-art-models/index');
    }

    public function listJson()
    {
        $items = ServiceArtModel::orderBy('title')->get();
        return response()->json($items);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'idempotency_key' => 'nullable|string|max:255',
            'title' => 'required|string|max:191',
            'unit' => 'nullable|string|max:50',
            'width' => 'nullable|numeric|min:0',
            'height' => 'nullable|numeric|min:0',
        ]);

        // Check for idempotency
        if (!empty($data['idempotency_key'])) {
            $existing = ServiceArtModel::where('idempotency_key', $data['idempotency_key'])->first();
            if ($existing) {
                return response()->json($existing, 201);
            }
        }

        // Set lock timestamp
        $data['idempotency_lock_at'] = now();

        $model = ServiceArtModel::create($data);
        return response()->json($model, 201);
    }

    public function update(Request $request, ServiceArtModel $serviceArtModel)
    {
        $data = $request->validate([
            'title' => 'required|string|max:191',
            'unit' => 'nullable|string|max:50',
            'width' => 'nullable|numeric|min:0',
            'height' => 'nullable|numeric|min:0',
        ]);

        try {
            $serviceArtModel->update($data);
            return response()->json($serviceArtModel);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Erro ao atualizar modelo'], 400);
        }
    }

    public function destroy(ServiceArtModel $serviceArtModel)
    {
        try {
            $serviceArtModel->delete();
            return response()->json(['success' => true]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Não foi possível excluir'], 400);
        }
    }
}

