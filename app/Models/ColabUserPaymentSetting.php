<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ColabUserPaymentSetting extends Model
{
    protected $table = 'colab_user_payment_settings';

    protected $fillable = [
        'user_id',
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
     * Get or create settings for a specific user
     */
    public static function getOrCreate($userId)
    {
        return self::firstOrCreate(
            ['user_id' => $userId],
            [
                'logo_development' => 0,
                'logo_vectorization' => 0,
                'art_feed' => 0,
                'art_story' => 0,
                'art_feed_story' => 0,
                'art_custom' => 0,
            ]
        );
    }

    /**
     * User relationship
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
