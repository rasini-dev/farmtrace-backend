<?php
namespace App\Http\Controllers;
use App\Models\Batch;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
class ProductController extends Controller {
    private const FERT = ['Organic', 'Chemical (NPK)', 'Mixed', 'None'];
    public function index() { return Product::with('farmer')->orderBy('name')->get(); }
    public function store(Request $r) {
        $d = $r->validate(['name' => 'required|string|max:100', 'price' => 'required|numeric|min:0.1|max:99999', 'stock' => 'required|integer|min:1|max:1000000', 'photo' => 'required',
            'fertilizer' => ['required', Rule::in(self::FERT)], 'harvested_on' => 'required|date|before_or_equal:today']);
        $path = $this->saveImage($r, 'photo', 'products'); abort_if(!$path, 422, 'Upload a photo of the vegetable.');
        return response()->json(Product::list($r->user(), $d['name'], (float) $d['price'], (int) $d['stock'], $d['fertilizer'], $d['harvested_on'], $path)->load('farmer'), 201);
    }
    public function update(Request $r, Product $product) {
        abort_unless($product->farmer_id === $r->user()->id, 403);
        $product->update($r->validate(['name' => 'sometimes|string|max:100', 'price' => 'sometimes|numeric|min:0.1|max:99999', 'stock' => 'sometimes|integer|min:0|max:1000000', 'fertilizer' => ['sometimes', Rule::in(self::FERT)], 'harvested_on' => 'sometimes|date|before_or_equal:today']));
        Batch::where('code', $product->batch_code)->update(['veg' => $product->name, 'quantity_kg' => $product->stock, 'fertilizer' => $product->fertilizer]);
        return $product->load('farmer');
    }
    public function destroy(Request $r, Product $product) {
        abort_unless($product->farmer_id === $r->user()->id, 403);
        abort_if($product->orderCount() > 0, 409, 'This vegetable has orders. Set its stock to 0 instead.');
        Batch::where('code', $product->batch_code)->delete(); $product->delete(); return response()->noContent();
    }
}
