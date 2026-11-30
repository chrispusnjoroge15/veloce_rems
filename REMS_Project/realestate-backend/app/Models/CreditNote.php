<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
class CreditNote extends Model {
    protected $fillable = ['ulid', 'invoice_id', 'note_number', 'amount', 'reason'];
    protected static function boot() { parent::boot(); static::creating(function ($m) { if (empty($m->ulid)) $m->ulid = (string) Str::ulid(); }); }
}
