<?php

namespace App\Http\Controllers\Admin;

use Inertia\Inertia;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Item;

class ItemController extends Controller
{
    public function index()
    {
        return Inertia::render('admin/settings/items/index');
    }

    public function listJson()
    {
        $items = Item::with('group')->orderBy('item_order')->get();
        return response()->json($items);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'group_invoice_id' => 'nullable|exists:group_invoice,id',
            'name' => 'required|string|max:191',
            'description' => 'nullable|string',
            'unit' => 'nullable|string|max:20',
            'value' => 'required|numeric',
            'tax' => 'nullable|numeric',
            'tax2' => 'nullable|numeric',
            'active' => 'nullable|boolean',
        ]);

        $item = Item::create($data);
        return response()->json($item, 201);
    }

    public function destroy(Item $item)
    {
        try {
            $item->delete();
            return response()->json(['success' => true]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Não foi possível excluir'], 400);
        }
    }


}

