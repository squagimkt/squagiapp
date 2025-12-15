<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * Base controller for admin controllers
 * 
 * Provides common functionality for listing, filtering, and pagination
 * to reduce code duplication across admin controllers.
 */
abstract class BaseAdminController extends Controller
{
    /**
     * Default pagination limit
     */
    protected int $defaultPerPage = 15;

    /**
     * Apply common filters to a query builder
     * 
     * Handles search (q), status, date ranges, and other common filters
     * 
     * @param Builder $query
     * @param array $filters
     * @param array $searchableFields Fields to search in (default: name, email)
     * @param array $filterableFields Additional fields that support direct filtering
     * @return Builder
     */
    protected function applyFilters(
        Builder $query,
        array $filters,
        array $searchableFields = ['name', 'email'],
        array $filterableFields = []
    ): Builder {
        // Search filter
        if (!empty($filters['q'])) {
            $q = trim($filters['q']);
            $query->where(function (Builder $qb) use ($q, $searchableFields) {
                foreach ($searchableFields as $field) {
                    $qb->orWhere($field, 'like', "%{$q}%");
                }
            });
        }

        // Status filter (can be comma-separated)
        if (!empty($filters['status'])) {
            $statuses = is_array($filters['status'])
                ? $filters['status']
                : explode(',', $filters['status']);
            $query->whereIn('status', array_filter($statuses));
        }

        // Date range filters
        if (!empty($filters['dateStart'])) {
            $query->whereDate('date', '>=', $filters['dateStart']);
        }
        if (!empty($filters['dateEnd'])) {
            $query->whereDate('date', '<=', $filters['dateEnd']);
        }

        // Additional filterable fields
        foreach ($filterableFields as $field) {
            if (!empty($filters[$field])) {
                if (is_array($filters[$field])) {
                    $query->whereIn($field, array_filter($filters[$field]));
                } else {
                    $query->where($field, $filters[$field]);
                }
            }
        }

        return $query;
    }

    /**
     * Get pagination parameters from request
     * 
     * @param Request $request
     * @return array ['perPage' => int, 'page' => int]
     */
    protected function getPaginationParams(Request $request): array
    {
        return [
            'perPage' => min((int)$request->input('perPage', $this->defaultPerPage), 100),
            'page' => max((int)$request->input('page', 1), 1),
        ];
    }

    /**
     * Get all filter parameters from request
     * 
     * @param Request $request
     * @return array Merged filters including pagination params
     */
    protected function getFilters(Request $request): array
    {
        $pagination = $this->getPaginationParams($request);
        return array_merge($pagination, $request->all());
    }

    /**
     * Build sort options for a query
     * 
     * @param Builder $query
     * @param Request $request
     * @param array $allowedFields Fields that can be sorted (default: created_at)
     * @return Builder
     */
    protected function applySorting(
        Builder $query,
        Request $request,
        array $allowedFields = ['created_at']
    ): Builder {
        $sortBy = $request->input('sortBy', 'created_at');
        $sortOrder = $request->input('sortOrder', 'desc');

        if (in_array($sortBy, $allowedFields) && in_array($sortOrder, ['asc', 'desc'])) {
            $query->orderBy($sortBy, $sortOrder);
        }

        return $query;
    }

    /**
     * Get counts for statistics (used in dashboards)
     * 
     * For example, total invoices, pending, paid, etc.
     * Override in child controllers to customize
     * 
     * @param Builder $statisticsQuery Base query with filters applied
     * @return array Associative array with counts
     */
    protected function getStatistics(Builder $statisticsQuery): array
    {
        return [
            'total' => $statisticsQuery->count(),
        ];
    }
}
