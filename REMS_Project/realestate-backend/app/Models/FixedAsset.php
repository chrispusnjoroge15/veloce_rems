<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class FixedAsset extends Model {
    protected $fillable = ['ulid', 'name', 'purchase_date', 'cost', 'salvage_value', 'useful_life', 'method', 'current_value'];
    protected $hidden = ['id'];
    
    public function getRouteKeyName() { return 'ulid'; }
    
    protected static function boot() {
        parent::boot();
        static::creating(function ($model) {
            if (empty($model->ulid)) {
                $model->ulid = (string) Str::ulid();
            }
        });
    }
}
