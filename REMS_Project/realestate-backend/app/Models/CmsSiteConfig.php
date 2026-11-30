<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class CmsSiteConfig extends Model
{
    protected $table = 'cms_site_configs';
    protected $guarded = ['id'];

    protected $casts = [
        'supported_locales' => 'array',
        'email_marketing_active' => 'boolean',
        'is_published' => 'boolean',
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