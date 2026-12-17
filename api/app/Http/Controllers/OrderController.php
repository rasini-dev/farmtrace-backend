<?php
namespace App\Http\Controllers;
use App\Models\Alert;
use App\Models\Batch;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
class OrderController extends Controller {
    private const NEXT = ['Pending' => ['Accepted', 'Rejected'], 'Accepted' => ['Shipped'], 'Shipped' => ['Delivered']];
    public function index(Request $r) {
        $u = $r->user();
        return Order::with(['product', 'retailer:id,name,business_name', 'farmer:id,name,business_name,bank_details,bank_name,bank_branch,account_number,account_holder_name,phone'])
            ->when($u->role === 'retailer', fn ($q) => $q->where('retailer_id', $u->id))->when($u->role === 'farmer', fn ($q) => $q->where('farmer_id', $u->id))->latest()->get();
    }
    public function store(Request $r) {
        \abort_unless($r->user()->role === 'retailer', 403);
        $d = $r->validate(['product_id' => 'required|exists:products,id', 'quantity_kg' => 'required|numeric|min:0.1|max:1000000', 'payment_method' => 'nullable|string|max:50', 'request_code' => 'nullable|string|max:50']);
        $order = DB::transaction(function () use ($d, $r) {
            $p = Product::lockForUpdate()->findOrFail($d['product_id']);
            abort_if($d['quantity_kg'] > $p->stock, 422, "Only {$p->stock} kg of {$p->name} is available.");
            $o = Order::create(['retailer_id' => $r->user()->id, 'farmer_id' => $p->farmer_id, 'product_id' => $p->id, 'quantity_kg' => $d['quantity_kg'], 'unit_price' => $p->price,
                'batch_id' => Batch::where('code', $p->batch_code)->value('id'), 'batch_code' => $p->batch_code, 'payment_method' => $d['payment_method'] ?? 'Cash on Delivery', 'request_code' => $d['request_code'] ?? null]);
            $o->update(['code' => 'ORD-' . (1000 + $o->id)]);
            Alert::to($p->farmer_id, "New order {$o->code}: {$d['quantity_kg']} kg of {$p->name}");
            return $o;
        });
        return response()->json($order->load('product'), 201);
    }
    public function updateStatus(Request $r, Order $order) {
        abort_unless($order->farmer_id === $r->user()->id, 403);
        $d = $r->validate(['status' => 'required|in:Accepted,Rejected,Shipped,Delivered', 'driver_name' => 'required_if:status,Shipped|nullable|string|max:80', 'driver_phone' => 'required_if:status,Shipped|nullable|string|max:20',
            'vehicle_no' => 'required_if:status,Shipped|nullable|string|max:20', 'eta' => 'required_if:status,Shipped|nullable|string|max:30']);
        abort_unless(in_array($d['status'], self::NEXT[$order->status] ?? [], true), 422, "An order that is {$order->status} cannot become {$d['status']}.");
        DB::transaction(function () use ($order, $d) {
            if ($d['status'] === 'Accepted') {
                $p = Product::lockForUpdate()->findOrFail($order->product_id);
                abort_if($order->quantity_kg > $p->stock, 422, "Only {$p->stock} kg left in stock.");
                $p->decrement('stock', $order->quantity_kg);
            }
            $extra = $d['status'] === 'Shipped' ? ['driver_name' => $d['driver_name'], 'driver_phone' => $d['driver_phone'], 'vehicle_no' => $d['vehicle_no'], 'eta' => $d['eta'], 'tracking_code'=> 'TRK-' . rand(10000,99999)] : [];
            $order->update(['status' => $d['status']] + $extra);
            Alert::to($order->retailer_id, "Order {$order->code} is now {$d['status']}");
        });
        return $order->fresh('product');
    }
    /** Retailer sends the bank transfer reference after the farmer accepted the request. */
    public function paymentReference(Request $r, Order $order) {
        abort_unless($order->retailer_id === $r->user()->id, 403);
        // abort_unless($order->payment_method === 'Bank Transfer', 422, 'This order is not paid by bank transfer.');
        abort_unless(in_array($order->status, ['Accepted', 'Shipped', 'Delivered'], true), 422, 'Wait until the farmer accepts the request.');
        abort_unless($order->payment_status === 'Unpaid', 422, 'A payment reference was already sent.');
        $d = $r->validate(['reference' => 'required|string|max:100']);
        $order->update(['payment_ref' => $d['reference'], 'payment_status' => 'Awaiting confirmation']);
        Alert::to($order->farmer_id, "Payment reference received for {$order->code}");
        return $order->fresh();
    }
    /** Farmer confirms the money arrived (bank transfer reference sent, or cash received on delivery). */
    public function confirmPayment(Request $r, Order $order) {
        abort_unless($order->farmer_id === $r->user()->id, 403);
        $ok = $order->payment_status === 'Awaiting confirmation' || ($order->payment_method === 'Cash on Delivery' && $order->status === 'Delivered' && $order->payment_status === 'Unpaid');
        abort_unless($ok, 422, 'There is no payment to confirm yet.');
        $order->update(['payment_status' => 'Paid']);
        Alert::to($order->retailer_id, "Payment confirmed for {$order->code}");
        return $order->fresh();
    }
    public function dispute(Request $r, Order $order) {
        abort_unless(in_array($r->user()->id, [$order->retailer_id, $order->farmer_id], true), 403);
        abort_if($order->dispute_status !== null, 422, 'A problem was already reported for this order.');
        $d = $r->validate(['note' => 'required|string|max:300']);
        $order->update(['dispute_status' => 'Open', 'dispute_note' => $d['note']]);
        User::where('role', 'admin')->pluck('id')->each(fn ($id) => Alert::to($id, "Dispute opened on {$order->code}"));
        Alert::to($r->user()->id === $order->retailer_id ? $order->farmer_id : $order->retailer_id, "A problem was reported on {$order->code}");
        return $order->fresh();
    }
    public function rate(Request $r, Order $order) {
        abort_unless($order->retailer_id === $r->user()->id, 403);
        abort_unless($order->status === 'Delivered', 422, 'You can rate an order after it is delivered.');
        abort_if($order->rating !== null, 422, 'You already rated this order.');
        $d = $r->validate(['stars' => 'required|integer|between:1,5']);
        $order->update(['rating' => $d['stars']]);
        Alert::to($order->farmer_id, "You received {$d['stars']} stars on {$order->code}");
        return $order->fresh();
    }
    public function pay(Request $r, Order $order) {
        abort_unless($order->retailer_id === $r->user()->id, 403);
        // abort_unless($order->payment_method === 'Bank Transfer', 422, 'This order is not paid by bank transfer.');
        abort_unless(in_array($order->status, ['Accepted', 'Shipped', 'Delivered'], true), 422, 'Wait until the farmer accepts the request.');
        abort_unless(in_array($order->payment_status, ['Unpaid', 'Pending', 'pending', null], true), 422, 'Payment was already sent.');
        $d = $r->validate(['reference' => 'nullable|string|max:100']);
         $order->update(['payment_ref' => $d['reference'] ?? $order->payment_ref, 'payment_status' => 'Paid']);
        Alert::to($order->farmer_id, "Payment sent for {$order->code}");
        return $order->fresh();
    }
}
