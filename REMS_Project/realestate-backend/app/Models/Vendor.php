<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUlids;

class Vendor extends Model {
    use HasUlids;
    protected $fillable = ['name', 'trade', 'phone', 'email', 'status'];
    protected $hidden = ['id'];
    public function getRouteKeyName() { return 'ulid'; }
}
