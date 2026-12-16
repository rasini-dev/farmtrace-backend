<?php
namespace App\Models;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
class Product extends Model {
    protected $guarded = ['id'];
    protected $hidden = ['farmer'];
    protected $appends = ['photo_url', 'farm', 'farmer_name', 'farm_lat', 'farm_lng'];
    protected function casts(): array { return ['harvested_on' => 'date:Y-m-d', 'price' => 'float']; }
    public function farmer() { return $this->belongsTo(User::class, 'farmer_id'); }
    public function orderCount(): int { return Order::where('product_id', $this->id)->count(); }
    public function getPhotoUrlAttribute(): ?string { return $this->photo_path ? asset('storage/' . $this->photo_path) : null; }
    public function getFarmAttribute(): ?string { return $this->farmer?->business_name ?? $this->farmer?->name; }
    public function getFarmLatAttribute(): ?float { return $this->farmer?->lat; }
    public function getFarmLngAttribute(): ?float { return $this->farmer?->lng; }
    public function getFarmerNameAttribute(): ?string { return $this->farmer?->name; }
    /** One listing = one product row plus one batch row that share a batch code like BATCH-20261128-001. */
    public static function list(User $farmer, string $name, float $price, int $stock, string $fert, string $harvest, ?string $photoPath = null): self {
        return DB::transaction(function () use ($farmer, $name, $price, $stock, $fert, $harvest, $photoPath) {
            $date = Carbon::parse($harvest); $n = static::where('harvested_on', $date->toDateString())->count() + 1;
            do { $code = sprintf('BATCH-%s-%03d', $date->format('Ymd'), $n++); } while (Batch::where('code', $code)->exists());
            $p = static::create(['farmer_id' => $farmer->id, 'name' => $name, 'price' => $price, 'stock' => $stock, 'photo_path' => $photoPath, 'batch_code' => $code, 'harvested_on' => $date->toDateString(), 'fertilizer' => $fert]);
            Batch::create(['code' => $code, 'farmer_id' => $farmer->id, 'veg' => $name, 'quantity_kg' => $stock, 'harvested_on' => $date->toDateString(), 'fertilizer' => $fert]);
            return $p;
        });
    }
}
