<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Order;

class CheckoutController extends Controller
{
    public function store(Request $request)
    {
        $request->validate([
            'product_id' => 'required',
            'quantity_kg' => 'required|numeric|min:1',
        ]);

        $product = \App\Models\Product::findOrFail($request->product_id);

        $farmerId = $product->farmer_id ?? $product->user_id ?? null;
        $unitPrice = $product->price_per_kg ?? $product->price ?? $product->unit_price ?? 0;

        $order = Order::create([
            'code' => 'ORD-' . strtoupper(uniqid()),
            'tracking_code' => 'TRK-' . strtoupper(uniqid()),
            'retailer_id' => $request->user()->id,
            'farmer_id' => $farmerId,
            'product_id' => $product->id,
            'quantity_kg' => $request->quantity_kg,
            'unit_price' => $unitPrice,
            'status' => 'pending',
            'request_code' => $request->request_code ?? 'REQ-' . strtoupper(uniqid()),
            'payment_method' => $request->payment_method ?? 'cash',
            'payment_status' => 'pending',
        ]);

        return response()->json(['message' => 'Order Created', 'order' => $order], 201);
    }
}
