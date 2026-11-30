<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class ChartOfAccount extends Model {
    protected $fillable = ['ulid', 'code', 'name', 'type', 'balance'];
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
