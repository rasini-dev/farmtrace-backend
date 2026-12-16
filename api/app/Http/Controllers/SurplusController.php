<?php
namespace App\Http\Controllers;
use App\Models\Alert;
use App\Models\Surplus;
use Illuminate\Http\Request;
class SurplusController extends Controller {
    public function index() { return Surplus::with('farmer:id,name,business_name')->orderBy('days_left')->get(); }
    public function store(Request $r) {
        $d = $r->validate(['product_name' => 'required|string|max:100', 'quantity_kg' => 'required|integer|min:1|max:1000000', 'days_left' => 'required|integer|between:0,30', 'price' => 'required|numeric|min:0|max:9999']);
        return response()->json(Surplus::create($d + ['farmer_id' => $r->user()->id]), 201);
    }
    public function claim(Request $r, Surplus $surplus) {
        $won = Surplus::whereKey($surplus->id)->whereNull('claimed_by')->update(['claimed_by' => $r->user()->id]);
        abort_if(!$won, 409, 'Someone already claimed this produce.');
        Alert::to($surplus->farmer_id, "{$surplus->product_name} surplus was claimed");
        return $surplus->fresh();
    }
}
