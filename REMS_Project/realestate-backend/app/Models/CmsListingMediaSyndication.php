<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class CmsListingMediaSyndication extends Model
{
    protected $table = 'cms_listing_media_syndications';
    protected $guarded = ['id'];

    protected $casts = [
        'price_amount' => 'decimal:2',
        'translations' => 'array',
        'syndication_channels' => 'array',
        'last_synced_at' => 'datetime',
    ];

    protected static function boot(): void
    {
        parent::boot();
        static::creating(function ($model) {
            if (empty($model->ulid)) {
                $model->ulid = strtolower((string) Str::ulid());
            }
        });
    }
}