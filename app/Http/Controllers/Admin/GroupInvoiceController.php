<?php

namespace App\Http\Controllers\Admin;

use Inertia\Inertia;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\GroupInvoice;

class GroupInvoiceController extends Controller
{
    public function index()
    {
        return Inertia::render('admin/settings/items-categories/index');
    }

    public function listJson()
    {
        $items = GroupInvoice::orderBy('name')->get();
        return response()->json($items);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:191',
            'description' => 'nullable|string',
        ]);
        $gi = GroupInvoice::create($data);
        return response()->json($gi, 201);
    }

    public function destroy(GroupInvoice $groupInvoice)
    {
        try {
            $groupInvoice->delete();
            return response()->json(['success' => true]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Não foi possível excluir'], 400);
        }
    }


}

