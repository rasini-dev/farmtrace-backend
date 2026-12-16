<?php
namespace App\Http\Controllers;
use App\Models\Batch;
use Illuminate\Http\Request;
class BatchController extends Controller {
    public function index(Request $r) { return Batch::when($r->user()->role === 'farmer', fn ($q) => $q->where('farmer_id', $r->user()->id))->latest()->get(); }
    public function store(Request $r) {
        $d = $r->validate(['veg' => 'required|string|max:100', 'quantity_kg' => 'required|integer|min:1|max:1000000', 'harvested_on' => 'required|date|before_or_equal:today']);
        do { $code = 'TRK-' . random_int(10000, 99999); } while (Batch::where('code', $code)->exists());
        return response()->json(Batch::create($d + ['code' => $code, 'farmer_id' => $r->user()->id]), 201);
    }
    /** Public: used by the QR code page /trace/{code}. Exposes only non-personal data. */
    public function trace(string $code) {
        $b = Batch::with('farmer', 'orders.retailer')->where('code', strtoupper($code))->firstOrFail();
        $age = $b->harvested_on->diffInDays(now());
        return ['code' => $b->code, 'veg' => $b->veg, 'fertilizer' => $b->fertilizer, 'quantity_kg' => $b->quantity_kg, 'harvested_on' => $b->harvested_on->toDateString(), 'farm' => $b->farmer->business_name ?? $b->farmer->name,
            'lat' => $b->farmer->lat, 'lng' => $b->farmer->lng, 'age_days' => $age, 'freshness' => $age <= 3 ? 'Fresh' : ($age <= 6 ? 'Sell soon' : 'Expiring'),
            'deliveries' => $b->orders->map(fn ($o) => ['order' => $o->code, 'status' => $o->status, 'retailer' => $o->retailer->business_name ?? $o->retailer->name, 'updated_at' => $o->updated_at])];
    }
}
