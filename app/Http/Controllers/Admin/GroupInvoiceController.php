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
            'idempotency_key' => 'nullable|string|max:255',
            'name' => 'required|string|max:191',
            'description' => 'nullable|string',
        ]);

        // Check for idempotency
        if (!empty($data['idempotency_key'])) {
            $existing = GroupInvoice::where('idempotency_key', $data['idempotency_key'])->first();
            if ($existing) {
                return response()->json($existing, 201);
            }
        }

        // Set lock timestamp
        $data['idempotency_lock_at'] = now();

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

