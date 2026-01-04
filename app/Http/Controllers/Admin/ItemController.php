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
            'idempotency_key' => 'nullable|string|max:255',
            // table renamed to items_categories
            'group_invoice_id' => 'nullable|exists:items_categories,id',
            'name' => 'required|string|max:191',
            'description' => 'nullable|string',
            'unit' => 'nullable|string|max:20',
            'value' => 'required|numeric',
            'active' => 'nullable|boolean',
        ]);

        // Check for idempotency
        if (!empty($data['idempotency_key'])) {
            $existing = Item::where('idempotency_key', $data['idempotency_key'])->first();
            if ($existing) {
                return response()->json($existing, 201);
            }
        }

        // Set lock timestamp
        $data['idempotency_lock_at'] = now();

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

