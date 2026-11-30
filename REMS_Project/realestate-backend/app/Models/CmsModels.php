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

class CmsCustomDomain extends Model
{
    protected $table = 'cms_custom_domains';
    protected $guarded = ['id'];

    protected $casts = [
        'is_verified' => 'boolean',
        'is_primary' => 'boolean',
        'verified_at' => 'datetime',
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

class CmsBlogPost extends Model
{
    protected $table = 'cms_blog_posts';
    protected $guarded = ['id'];

    protected $casts = [
        'translations' => 'array',
        'published_at' => 'datetime',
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

class CmsOnlineApplication extends Model
{
    protected $table = 'cms_online_applications';
    protected $guarded = ['id'];

    protected $casts = [
        'monthly_income' => 'decimal:2',
        'offered_budget' => 'decimal:2',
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

    public function contact()
    {
        return $this->belongsTo(CrmContact::class, 'crm_contact_id');
    }

    public function deal()
    {
        return $this->belongsTo(CrmDeal::class, 'crm_deal_id');
    }
}