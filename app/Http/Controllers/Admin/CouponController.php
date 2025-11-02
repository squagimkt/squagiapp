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
        $items = Coupon::orderBy('code')->get();
        return response()->json($items);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'code' => 'required|string|max:64',
            'type' => 'required|string',
            'value' => 'required|numeric',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date',
            'active' => 'nullable|boolean',
        ]);
        $coupon = Coupon::create($data);
        return response()->json($coupon, 201);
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
