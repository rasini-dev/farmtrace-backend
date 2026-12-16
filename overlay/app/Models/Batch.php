<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Batch extends Model {
    protected $guarded = ['id'];
    protected function casts(): array { return ['harvested_on' => 'date:Y-m-d']; }
    public function farmer() { return $this->belongsTo(User::class, 'farmer_id'); }
    public function orders() { return $this->hasMany(Order::class); }
}
