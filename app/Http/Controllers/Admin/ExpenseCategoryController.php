<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ExpenseCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class ExpenseCategoryController extends Controller
{
    public function index(Request $request)
    {
        // Provide the Inertia page with initial categories list
        $categories = ExpenseCategory::with('parent')
            ->orderBy('name')
            ->get(['id', 'name', 'description', 'category_id']);

        return Inertia::render('admin/expenses/categories', [
            'categories' => $categories,
        ]);
    }

    public function listJson(Request $request)
    {
        $query = ExpenseCategory::query()->with('parent');
        if ($search = trim((string) $request->get('q'))) {
            $query->where('name', 'like', "%{$search}%");
        }
        $items = $query->orderBy('name')->get(['id', 'name', 'description', 'category_id']);
        return response()->json($items);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'idempotency_key' => 'nullable|string|max:255',
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string'],
            'category_id' => ['nullable', 'integer', 'exists:expense_categories,id'],
        ]);

        // Check for idempotency
        if (!empty($data['idempotency_key'])) {
            $existing = ExpenseCategory::where('idempotency_key', $data['idempotency_key'])->first();
            if ($existing) {
                if ($request->wantsJson()) {
                    return response()->json($existing, 201);
                }
                return back();
            }
        }

        // Set lock timestamp
        $data['idempotency_lock_at'] = now();

        $category = ExpenseCategory::create($data);

        if ($request->wantsJson()) {
            return response()->json(['category' => $category], 201);
        }

        return back();
    }

    public function destroy(Request $request, ExpenseCategory $category)
    {
        // Block delete for system category "Colaborador"
        if (mb_strtolower($category->name) === mb_strtolower('Colaborador')) {
            $msg = 'A categoria "Colaborador" é do sistema e não pode ser excluída.';
            return $request->wantsJson()
                ? response()->json(['message' => $msg], 409)
                : back()->withErrors(['category' => $msg]);
        }

        // Guard: block delete if there are expenses using this category
        $hasExpenses = DB::table('expenses')->where('category_id', $category->id)->exists();
        if ($hasExpenses) {
            $msg = 'Não é possível excluir: existem despesas vinculadas a esta categoria.';
            return $request->wantsJson()
                ? response()->json(['message' => $msg], 409)
                : back()->withErrors(['category' => $msg]);
        }

        // Optional safety: block if it has child categories to avoid orphans
        $hasChildren = ExpenseCategory::where('category_id', $category->id)->exists();
        if ($hasChildren) {
            $msg = 'Não é possível excluir: categoria possui subcategorias.';
            return $request->wantsJson()
                ? response()->json(['message' => $msg], 409)
                : back()->withErrors(['category' => $msg]);
        }

        $category->delete();

        return $request->wantsJson()
            ? response()->json(['ok' => true])
            : back();
    }
}
