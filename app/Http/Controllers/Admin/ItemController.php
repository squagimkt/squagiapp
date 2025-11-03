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

    public function listJson(Request $request)
    {
        // Support filters: q (search name), page_size, page, category (group_invoice_id), status (true/false)
        $q = $request->query('q');
        $pageSize = $request->query('page_size');
        $category = $request->query('category');
        $status = $request->query('status');

        $query = Item::with('group')->orderBy('item_order');

        if ($q) {
            $query->where('name', 'like', '%' . $q . '%');
        }

        if ($category !== null && $category !== '') {
            $query->where('group_invoice_id', $category);
        }

        if ($status !== null && $status !== '') {
            // convert 'true'/'false' strings
            if ($status === 'true' || $status === '1') {
                $query->where('active', true);
            } elseif ($status === 'false' || $status === '0') {
                $query->where('active', false);
            }
        }

        // Pagination if page_size provided and > 0
        if ($pageSize !== null && is_numeric($pageSize) && intval($pageSize) > 0) {
            $perPage = intval($pageSize);
            $items = $query->paginate($perPage);
            return response()->json($items);
        }

        $items = $query->get();
        return response()->json($items);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            // table renamed to items_categories
            'group_invoice_id' => 'nullable|exists:items_categories,id',
            'name' => 'required|string|max:191',
            'description' => 'nullable|string',
            'unit' => 'nullable|string|max:20',
            'value' => 'required|numeric',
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

    public function update(Request $request, Item $item)
    {
        $data = $request->validate([
            'group_invoice_id' => 'nullable|exists:items_categories,id',
            'name' => 'required|string|max:191',
            'description' => 'nullable|string',
            'unit' => 'nullable|string|max:20',
            'value' => 'required|numeric',
            'active' => 'nullable|boolean',
        ]);

        try {
            $item->update($data);
            return response()->json($item);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Não foi possível atualizar'], 400);
        }
    }


}

