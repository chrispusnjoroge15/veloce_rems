<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class SecurityDeposit extends Model {
    protected $fillable = ['ulid', 'lease_id', 'amount', 'status', 'received_date'];
    protected $hidden = ['id'];

    protected static function boot() {
        parent::boot();
        static::creating(function ($m) { if (empty($m->ulid)) $m->ulid = (string) Str::ulid(); });
    }
    public function lease() { return $this->belongsTo(Lease::class); }
}
