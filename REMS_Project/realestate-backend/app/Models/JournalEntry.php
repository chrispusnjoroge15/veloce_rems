<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class JournalEntry extends Model {
    protected $fillable = ['ulid', 'date', 'reference', 'description', 'status'];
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
    
    public function lines() { return $this->hasMany(JournalEntryLine::class); }
}
