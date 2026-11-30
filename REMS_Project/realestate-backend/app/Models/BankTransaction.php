<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
class BankTransaction extends Model {
    protected $fillable = ['ulid', 'bank_account_id', 'date', 'description', 'amount', 'type', 'status'];
    protected static function boot() { parent::boot(); static::creating(function ($m) { if (empty($m->ulid)) $m->ulid = (string) Str::ulid(); }); }
}
