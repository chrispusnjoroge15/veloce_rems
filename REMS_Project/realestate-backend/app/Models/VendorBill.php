<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
class VendorBill extends Model {
    protected $fillable = ['ulid', 'vendor_id', 'bill_number', 'amount', 'due_date', 'status'];
    protected static function boot() { parent::boot(); static::creating(function ($m) { if (empty($m->ulid)) $m->ulid = (string) Str::ulid(); }); }
    public function vendor() { return $this->belongsTo(Vendor::class); }
}
