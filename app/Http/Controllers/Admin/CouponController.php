<?php

namespace App\Http\Controllers\Admin;

use Inertia\Inertia;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Coupon;

class CouponController extends Controller
{
    public function index()
    {
        return Inertia::render('admin/settings/coupons/index');
    }

    public function listJson()
    {
        $q = request()->query('q');
        $pageSize = (int) request()->query('page_size', 25);
        $page = (int) request()->query('page', 1);
        $start = request()->query('start');
        $end = request()->query('end');

        $query = Coupon::orderBy('code');

        if ($q) {
            $query->where('code', 'like', "%{$q}%");
        }

        // If start or end provided, filter coupons that are active at any point in the given period
        if ($start || $end) {
            // make both bounds present
            if (! $start) $start = $end;
            if (! $end) $end = $start;

            // coupon starts on or before range end (or has null start)
            $query->where(function($b) use ($end) {
                $b->whereNull('start_date')->orWhere('start_date', '<=', $end);
            });

            // coupon ends on or after range start (or has null end)
            $query->where(function($b) use ($start) {
                $b->whereNull('end_date')->orWhere('end_date', '>=', $start);
            });

            // only consider coupons marked active
            $query->where('active', true);
        }

        if ($pageSize > 0) {
            $paginator = $query->paginate($pageSize, ['*'], 'page', $page);
            $items = $paginator->items();
            $meta = [
                'total' => $paginator->total(),
                'per_page' => $paginator->perPage(),
                'current_page' => $paginator->currentPage(),
                'from' => $paginator->firstItem(),
                'to' => $paginator->lastItem(),
                'last_page' => $paginator->lastPage(),
            ];
        } else {
            $collection = $query->get();
            $items = $collection->all();
            $count = $collection->count();
            $meta = [
                'total' => $count,
                'per_page' => 0,
                'current_page' => 1,
                'from' => $count ? 1 : null,
                'to' => $count ? $count : null,
                'last_page' => 1,
            ];
        }

        return response()->json(['data' => $items, 'meta' => $meta]);
    }

    public function update(Request $request, Coupon $coupon)
    {
        $data = $request->validate([
            'code' => 'required|string|max:64',
            'type' => 'required|string',
            'value' => 'required|numeric',
            'start_date' => 'nullable|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'active' => 'nullable|boolean',
            'max_uses' => 'nullable|integer|min:1',
            'max_uses_per_company' => 'nullable|integer|min:1',
        ]);

        try {
            $coupon->update($data);
            return response()->json($coupon);
        } catch (\Illuminate\Database\QueryException $e) {
            // detect duplicate entry on code unique index
            if (str_contains($e->getMessage(), 'Duplicate entry')) {
                return response()->json([
                    'message' => 'Dados inválidos',
                    'errors' => ['code' => ['O código informado já existe.']]
                ], 422);
            }
            throw $e;
        }
    }
    public function store(Request $request)
    {
        $data = $request->validate([
            'idempotency_key' => 'nullable|string|max:255',
            'code' => 'required|string|max:64',
            'type' => 'required|string',
            'value' => 'required|numeric',
            'start_date' => 'nullable|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'active' => 'nullable|boolean',
            'max_uses' => 'nullable|integer|min:1',
            'max_uses_per_company' => 'nullable|integer|min:1',
        ]);

        // Check for idempotency
        if (!empty($data['idempotency_key'])) {
            $existing = Coupon::where('idempotency_key', $data['idempotency_key'])->first();
            if ($existing) {
                return response()->json($existing, 201);
            }
        }

        // Set lock timestamp
        $data['idempotency_lock_at'] = now();

        try {
            $coupon = Coupon::create($data);
            return response()->json($coupon, 201);
        } catch (\Illuminate\Database\QueryException $e) {
            if (str_contains($e->getMessage(), 'Duplicate entry')) {
                return response()->json([
                    'message' => 'Dados inválidos',
                    'errors' => ['code' => ['O código informado já existe.']]
                ], 422);
            }
            throw $e;
        }
    }

    public function destroy(Coupon $coupon)
    {
        try {
            $coupon->delete();
            return response()->json(['success' => true]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Não foi possível excluir'], 400);
        }
    }

}
