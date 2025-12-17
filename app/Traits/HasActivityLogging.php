<?php

namespace App\Traits;

use App\Observers\ActivityObserver;

/**
 * Trait que registra automaticamente o ActivityObserver no modelo
 */
trait HasActivityLogging
{
    /**
     * Boot the trait
     */
    protected static function bootHasActivityLogging()
    {
        static::observe(ActivityObserver::class);
    }
}
