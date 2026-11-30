<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class TaxRecord extends Model {
    protected $fillable = ['ulid', 'period', 'type', 'amount', 'status'];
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
