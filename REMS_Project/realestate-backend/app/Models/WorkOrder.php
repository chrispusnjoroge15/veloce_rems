<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class WorkOrder extends Model
{
    // Removed HasUlids to prevent primary key conflicts
    protected $fillable = [
        'ulid', 'title', 'description', 'property_id', 'unit_id', 'vendor_id', 'priority', 'status', 'cost'
    ];

    protected $hidden = ['id'];

    public function getRouteKeyName()
    {
        return 'ulid';
    }

    // Manually generate the ULID when a new record is created
    protected static function boot()
    {
        parent::boot();
        static::creating(function ($model) {
            if (empty($model->ulid)) {
                $model->ulid = (string) Str::ulid();
            }
        });
    }
    
    public function property() { return $this->belongsTo(Property::class); }
    public function unit() { return $this->belongsTo(Unit::class); }
    public function vendor() { return $this->belongsTo(Vendor::class); }
}
