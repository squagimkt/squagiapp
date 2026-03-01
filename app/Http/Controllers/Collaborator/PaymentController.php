<?php

namespace App\Http\Controllers\Collaborator;

use App\Http\Controllers\Controller;
use App\Models\ColabPayment;
use App\Models\ExpenseColabPayment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class PaymentController extends Controller
{
    /**
     * List payments for authenticated collaborator
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        
        // Build query for collaborator's payments
        $paymentsQuery = ColabPayment::where('user_id', $user->id);

        // Apply filters
        if ($request->get('status')) {
            $paymentsQuery->where('status', $request->get('status'));
        }

        // Date range filter
        if ($request->get('dateStart')) {
            $paymentsQuery->whereDate('created_at', '>=', $request->get('dateStart'));
        }
        if ($request->get('dateEnd')) {
            $paymentsQuery->whereDate('created_at', '<=', $request->get('dateEnd'));
        }

        // Search by ID
        if ($request->get('q')) {
            $paymentsQuery->where('id', 'like', '%' . $request->get('q') . '%');
        }

        // Pagination
        $perPage = (int)$request->get('perPage', 10);
        $page = (int)$request->get('page', 1);
        $paymentsData = $paymentsQuery->orderBy('created_at', 'desc')->paginate($perPage, ['*'], 'page', $page);

        // Calculate analytics
        $allPayments = ColabPayment::where('user_id', $user->id)->get();
        $analytics = [
            'total' => $allPayments->count(),
            'totalValue' => $allPayments->sum('value'),
            'pending' => $allPayments->where('status', 'pending')->count(),
            'pendingValue' => $allPayments->where('status', 'pending')->sum('value'),
            'requested' => $allPayments->where('status', 'requested')->count(),
            'requestedValue' => $allPayments->where('status', 'requested')->sum('value'),
            'received' => $allPayments->where('status', 'received')->count(),
            'receivedValue' => $allPayments->where('status', 'received')->sum('value'),
        ];

        return Inertia::render('collaborator/payments/Index', [
            'paymentsData' => $paymentsData->items(),
            'paymentsMeta' => [
                'current_page' => $paymentsData->currentPage(),
                'last_page' => $paymentsData->lastPage(),
                'total' => $paymentsData->total(),
                'per_page' => $paymentsData->perPage(),
                'from' => $paymentsData->firstItem(),
                'to' => $paymentsData->lastItem(),
            ],
            'analytics' => $analytics,
            'filters' => [
                'q' => $request->get('q', ''),
                'status' => $request->get('status', ''),
                'dateStart' => $request->get('dateStart', ''),
                'dateEnd' => $request->get('dateEnd', ''),
                'perPage' => $perPage,
            ],
        ]);
    }

    /**
     * Request payment for selected earnings
     */
    public function requestPayment(Request $request)
    {
        $user = Auth::user();

        $validated = $request->validate([
            'payment_ids' => 'required|array|min:1',
            'payment_ids.*' => 'integer|exists:colab_payments,id',
            'company_id' => 'nullable|integer|exists:companies,id',
        ]);

        // Verify all payments belong to authenticated user
        $payments = ColabPayment::whereIn('id', $validated['payment_ids'])
            ->where('user_id', $user->id)
            ->where('status', 'pending')
            ->get();

        if ($payments->count() !== count($validated['payment_ids'])) {
            return response()->json([
                'success' => false,
                'message' => 'Um ou mais ganhos não são válidos ou não pertencem a você.'
            ], 403);
        }

        // Update status to 'requested'
        ColabPayment::whereIn('id', $validated['payment_ids'])->update(['status' => 'requested']);

        return response()->json([
            'success' => true,
            'message' => 'Ganhos solicitados com sucesso!'
        ]);
    }
}
