<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\Expense;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class FinancialStatementController extends Controller
{
    /**
     * Get financial statement (paid invoices and paid expenses)
     */
    public function statement(Request $request)
    {
        try {
            $user = Auth::user();
            
            // Verify user is authenticated
            if (!$user) {
                return response()->json(['error' => 'Unauthorized'], 401);
            }
            
            $perPage = (int) $request->input('per_page', 25);
            $page = (int) $request->input('page', 1);
            $type = $request->input('type', '');
            $search = $request->input('q', '');
            $startDate = $request->input('start_date', '');
            $endDate = $request->input('end_date', '');
            
            // Get paid invoices for user's companies
            // Check what companies the user has access to
            $companyIds = $user->companies()->pluck('id');
            
            // If no companies, return empty
            if ($companyIds->isEmpty()) {
                return response()->json([
                    'data' => [],
                    'current_page' => 1,
                    'per_page' => $perPage,
                    'total' => 0,
                    'last_page' => 1,
                ]);
            }
            
            $invoices = Invoice::whereIn('company_id', $companyIds->toArray())
                ->where('status', 'paid')
                ->select('id', 'company_id', 'date', 'value', 'status', 'clientnote', 'type as invoice_type')
                ->get()
                ->map(function ($invoice) {
                    return [
                        'id' => $invoice->id,
                        'type' => 'invoice',
                        'date' => $invoice->date,
                        'description' => $invoice->clientnote ?: "Invoice #{$invoice->id}",
                        'amount' => floatval($invoice->value),
                        'client_name' => 'N/A',
                        'invoice_type' => $invoice->invoice_type,
                    ];
                });

            // Get paid expenses for user's companies
            $expenses = Expense::whereIn('company_id', $companyIds->toArray())
                ->where('status', 'paid')
                ->select('id', 'company_id', 'payment_limit_date', 'value', 'status', 'comment')
                ->get()
                ->map(function ($expense) {
                    return [
                        'id' => $expense->id,
                        'type' => 'expense',
                        'date' => $expense->payment_limit_date,
                        'description' => $expense->comment ?: "Expense #{$expense->id}",
                        'amount' => floatval($expense->value),
                        'client_name' => null,
                    ];
                });

            // Merge collections
            $statement = $invoices->concat($expenses);

            // Apply type filter
            if ($type) {
                $statement = $statement->filter(fn ($item) => $item['type'] === $type);
            }

            // Apply search filter
            if ($search) {
                $searchLower = strtolower($search);
                $statement = $statement->filter(fn ($item) => 
                    str_contains(strtolower($item['description']), $searchLower) ||
                    (isset($item['client_name']) && str_contains(strtolower($item['client_name'] ?? ''), $searchLower)) ||
                    str_contains((string)$item['id'], $search)
                );
            }

            // Apply date filters
            if ($startDate) {
                $start = \Carbon\Carbon::createFromFormat('Y-m-d', $startDate)->startOfDay();
                $statement = $statement->filter(fn ($item) => \Carbon\Carbon::parse($item['date']) >= $start);
            }

            if ($endDate) {
                $end = \Carbon\Carbon::createFromFormat('Y-m-d', $endDate)->endOfDay();
                $statement = $statement->filter(fn ($item) => \Carbon\Carbon::parse($item['date']) <= $end);
            }

            // Sort by date (most recent first)
            $statement = $statement->sortByDesc('date')->values();

            $total = $statement->count();

            // Apply pagination
            if ($perPage > 0) {
                $offset = ($page - 1) * $perPage;
                $data = $statement->slice($offset, $perPage)->values();
                $lastPage = ceil($total / $perPage);

                return response()->json([
                    'data' => $data->all(),
                    'current_page' => $page,
                    'per_page' => $perPage,
                    'total' => $total,
                    'last_page' => $lastPage,
                ]);
            }

            return response()->json([
                'data' => $statement->all(),
                'current_page' => 1,
                'per_page' => $total,
                'total' => $total,
                'last_page' => 1,
            ]);
        } catch (\Exception $e) {
            Log::error('FinancialStatementController::statement error', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);
            
            return response()->json([
                'error' => 'Failed to retrieve financial statement',
                'debug' => $e->getMessage()
            ], 500);
        }
    }
}
