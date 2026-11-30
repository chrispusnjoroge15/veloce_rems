<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
class OwnerDisbursement extends Model {
    protected $fillable = ['ulid', 'user_id', 'property_id', 'payout_date', 'amount', 'status', 'reference'];
    protected static function boot() { parent::boot(); static::creating(function ($m) { if (empty($m->ulid)) $m->ulid = (string) Str::ulid(); }); }
    public function owner() { return $this->belongsTo(User::class, 'user_id'); }
    public function property() { return $this->belongsTo(Property::class); }
}
