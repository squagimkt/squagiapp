<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExpenseColabSetting extends Model
{
    protected $table = 'expense_colab_settings';

    protected $fillable = [
        'logo_development',
        'logo_vectorization',
        'art_feed',
        'art_story',
        'art_feed_story',
        'art_custom',
    ];

    protected $casts = [
        'logo_development' => 'decimal:2',
        'logo_vectorization' => 'decimal:2',
        'art_feed' => 'decimal:2',
        'art_story' => 'decimal:2',
        'art_feed_story' => 'decimal:2',
        'art_custom' => 'decimal:2',
    ];

    /**
     * Get or create the global settings
     */
    public static function getGlobal()
    {
        return self::firstOrCreate([]);
    }
}
