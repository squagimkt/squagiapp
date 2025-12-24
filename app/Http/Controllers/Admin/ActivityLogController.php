<?php

namespace App\Http\Controllers\Admin;

use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ActivityLogController
{
    public function index(Request $request)
    {
        $query = ActivityLog::query();

        // Filtros
        if ($request->filled('user_type')) {
            $query->where('user_type', $request->user_type);
        }

        if ($request->filled('action')) {
            $query->where('action', $request->action);
        }

        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('description', 'like', "%{$search}%")
                  ->orWhere('user_name', 'like', "%{$search}%")
                  ->orWhereHas('user', function ($q) use ($search) {
                      $q->where('first_name', 'like', "%{$search}%")
                        ->orWhere('last_name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                  });
            });
        }

        // Ordenação e paginação
        $perPage = $request->get('perPage', 10);
        $logs = $query->with(['user', 'company', 'changes', 'meta'])
            ->orderBy('created_at', 'desc')
            ->paginate($perPage)
            ->withQueryString();

        // Obter opções para filtros
        $userTypes = ['user', 'system', 'webhook'];
        $actions = ActivityLog::distinct('action')->pluck('action')->filter()->toArray();
        $categories = ActivityLog::distinct('category')->pluck('category')->filter()->toArray();

        return Inertia::render('admin/activity-logs/Index', [
            'logs' => $logs,
            'filters' => [
                'userTypes' => $userTypes,
                'actions' => $actions,
                'categories' => $categories,
            ],
            'query' => $request->all(),
        ]);
    }

    public function show($id)
    {
        $log = ActivityLog::with(['user', 'company', 'changes', 'meta'])
            ->findOrFail($id);

        return Inertia::render('admin/activity-logs/show', [
            'log' => $log,
        ]);
    }
}
