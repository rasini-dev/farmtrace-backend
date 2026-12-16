<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Order extends Model {
    protected $guarded = ['id'];
    public function product() { return $this->belongsTo(Product::class); }
    public function retailer() { return $this->belongsTo(User::class, 'retailer_id'); }
    public function farmer() { return $this->belongsTo(User::class, 'farmer_id'); }
}
