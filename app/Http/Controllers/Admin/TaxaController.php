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
            'title' => 'required|string|max:191',
            'type' => 'required|string',
            'value' => 'required|numeric',
        ]);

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

