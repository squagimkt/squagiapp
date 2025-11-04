<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Estimate;
use Illuminate\Http\Request;
use Inertia\Inertia;

class EstimateController extends Controller
{
    public function index(Request $request)
    {
        $estimates = Estimate::orderBy('date', 'desc')->paginate(15);
        return Inertia::render('admin/estimates/index', [
            'estimatesData' => $estimates->items(),
            'estimatesMeta' => [
                'current_page' => $estimates->currentPage(),
                'last_page' => $estimates->lastPage(),
                'per_page' => $estimates->perPage(),
                'total' => $estimates->total(),
            ],
        ]);
    }

    public function create()
    {
        return Inertia::render('admin/estimates/create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'company_id' => 'nullable|integer|exists:companies,id',
            'type' => 'nullable|string',
            'date' => 'nullable|date',
            'expiry_date' => 'nullable|date',
            'subtotal' => 'nullable|numeric',
            'total_tax' => 'nullable|numeric',
            'discount' => 'nullable|numeric',
            'total' => 'nullable|numeric',
            'admin_note' => 'nullable|string',
            'client_note' => 'nullable|string',
        ]);

        $data['hash'] = bin2hex(random_bytes(8));
        $estimate = Estimate::create($data);

        return redirect()->route('admin.estimates.show', $estimate->id);
    }

    public function show(int $id)
    {
        $est = Estimate::findOrFail($id);
        return Inertia::render('admin/estimates/view', ['estimate' => $est]);
    }

    public function update(Request $request, int $id)
    {
        $est = Estimate::findOrFail($id);
        $data = $request->validate([
            'company_id' => 'nullable|integer|exists:companies,id',
            'type' => 'nullable|string',
            'date' => 'nullable|date',
            'expiry_date' => 'nullable|date',
            'subtotal' => 'nullable|numeric',
            'total_tax' => 'nullable|numeric',
            'discount' => 'nullable|numeric',
            'total' => 'nullable|numeric',
            'admin_note' => 'nullable|string',
            'client_note' => 'nullable|string',
        ]);
        $est->update($data);
        return redirect()->route('admin.estimates.show', $est->id)->with('success', 'Orçamento atualizado');
    }

    public function accept(Request $request, int $id)
    {
        $est = Estimate::findOrFail($id);
        $est->status = 'accepted';
        $est->save();
        return redirect()->route('admin.estimates.show', $est->id)->with('success', 'Orçamento aceito');
    }
}
