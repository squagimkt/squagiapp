<?php

namespace App\Services;

use App\Models\LeadStage;
use App\Models\LeadSource;
use App\Models\ExpenseCategory;
use App\Models\Taxa;
use App\Models\Item;
use Illuminate\Support\Facades\Cache;
use Illuminate\Database\Eloquent\Collection;

/**
 * Service for caching static reference data
 * 
 * Caches frequently accessed static data like stages, sources, categories, etc.
 * Provides centralized cache invalidation when data changes.
 */
class StaticDataCache
{
    /**
     * Cache key prefix for static data
     */
    private const CACHE_PREFIX = 'static_data:';
    
    /**
     * Default cache duration (24 hours)
     */
    private const DEFAULT_TTL = 86400;

    /**
     * Get all lead stages (cached)
     * 
     * @return Collection
     */
    public function getLeadStages(): Collection
    {
        return Cache::remember(
            self::CACHE_PREFIX . 'lead_stages',
            self::DEFAULT_TTL,
            fn() => LeadStage::orderBy('position')->get()
        );
    }

    /**
     * Get all lead sources (cached)
     * 
     * @return Collection
     */
    public function getLeadSources(): Collection
    {
        return Cache::remember(
            self::CACHE_PREFIX . 'lead_sources',
            self::DEFAULT_TTL,
            fn() => LeadSource::orderBy('position')->get()
        );
    }

    /**
     * Get all expense categories (cached)
     * 
     * @return Collection
     */
    public function getExpenseCategories(): Collection
    {
        return Cache::remember(
            self::CACHE_PREFIX . 'expense_categories',
            self::DEFAULT_TTL,
            fn() => ExpenseCategory::orderBy('name')->get()
        );
    }

    /**
     * Get all taxa (taxes/fees) - cached
     * 
     * @return Collection
     */
    public function getTaxas(): Collection
    {
        return Cache::remember(
            self::CACHE_PREFIX . 'taxas',
            self::DEFAULT_TTL,
            fn() => Taxa::orderBy('name')->get()
        );
    }

    /**
     * Get all items (cached)
     * 
     * @return Collection
     */
    public function getItems(): Collection
    {
        return Cache::remember(
            self::CACHE_PREFIX . 'items',
            self::DEFAULT_TTL,
            fn() => Item::orderBy('name')->get()
        );
    }

    /**
     * Invalidate a specific cache key
     * 
     * @param string $dataType The type of data (lead_stages, lead_sources, etc.)
     * @return void
     */
    public function invalidate(string $dataType): void
    {
        Cache::forget(self::CACHE_PREFIX . $dataType);
    }

    /**
     * Invalidate all static data caches
     * 
     * @return void
     */
    public function invalidateAll(): void
    {
        Cache::forget(self::CACHE_PREFIX . 'lead_stages');
        Cache::forget(self::CACHE_PREFIX . 'lead_sources');
        Cache::forget(self::CACHE_PREFIX . 'expense_categories');
        Cache::forget(self::CACHE_PREFIX . 'taxas');
        Cache::forget(self::CACHE_PREFIX . 'items');
    }
}
