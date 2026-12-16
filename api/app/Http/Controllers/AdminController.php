<?php
namespace App\Http\Controllers;
use App\Models\Alert;
use App\Models\AuditLog;
use App\Models\Batch;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use function abort_if;
use function abort_unless;
class AdminController extends Controller {
    public function stats(Request $r) {
        abort_unless($r->user()?->role == 'admin', 403);
        return ['users' => User::count(), 'farmers' => User::where('role', 'farmer')->count(), 'retailers' => User::where('role', 'retailer')->count(), 'pending_users' => User::where('status', 'Pending')->count(), 'batches' => Batch::count(),
            'orders' => Order::count(), 'open_disputes' => Order::where('dispute_status', 'Open')->count(), 'orders_by_status' => Order::selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'), 'kg_traced' => (int) Batch::sum('quantity_kg')];
    }
    public function users() { return User::latest()->get(); }
    public function setStatus(Request $r, User $user) {
        $d = $r->validate(['status' => 'required|in:Active,Pending,Suspended']);
       abort_if($user->id === $r->user()->id, 422, 'You cannot change your own status.');
        $user->update($d); if ($d['status'] === 'Suspended') $user->tokens()->delete();
        AuditLog::record($r->user()->id, "User {$user->name} set to {$d['status']}");
        return $user;
    }
    public function audit() { return AuditLog::latest()->limit(100)->get(); }
    public function resolve(Request $r, Order $order) {
        $d = $r->validate(['resolution' => 'required|string|max:300']);
        abort_unless($order->dispute_status === 'Open', 422, 'There is no open dispute on this order.');
        $order->update(['dispute_status' => 'Resolved', 'dispute_note' => $d['resolution']]);
        AuditLog::record($r->user()->id, "Resolved dispute on {$order->code}: {$d['resolution']}");
        Alert::to($order->retailer_id, "The admin resolved the problem on {$order->code}"); Alert::to($order->farmer_id, "The admin resolved the problem on {$order->code}");
        return $order->fresh();
    }
    public function cancel(Request $r, Order $order) {
        $d = $r->validate(['reason' => 'nullable|string|max:300']);
       abort_unless(in_array($order->status, ['Pending', 'Accepted'], true), 422, 'Only pending or accepted orders can be cancelled.');
        DB::transaction(function () use ($order, $d, $r) {
            if ($order->status === 'Accepted') Product::whereKey($order->product_id)->increment('stock', $order->quantity_kg);
            $order->update(['status' => 'Rejected']);
            AuditLog::record($r->user()->id, "Cancelled {$order->code}: {$d['reason']}");
            Alert::to($order->retailer_id, "Order {$order->code} was cancelled by the admin"); Alert::to($order->farmer_id, "Order {$order->code} was cancelled by the admin");
        });
        return $order->fresh();
    }
    public function removeProduct(Request $r, Product $product) {
        $d = $r->validate(['reason' => 'required|string|max:300']); $hasOrders = $product->orderCount() > 0;
        DB::transaction(function () use ($product, $d, $r, $hasOrders) {
            if ($hasOrders) { $product->update(['stock' => 0]); } else { Batch::where('code', $product->batch_code)->delete(); $product->delete(); }
            AuditLog::record($r->user()->id, "Removed listing {$product->name}: {$d['reason']}");
            Alert::to($product->farmer_id, "Your listing {$product->name} was removed by the admin: {$d['reason']}");
        });
        return response()->json(['message' => $hasOrders ? 'Listing hidden because it has orders.' : 'Listing removed.']);
    }
    public function announce(Request $r) {
        $d = $r->validate(['text' => 'required|string|max:200']); $now = now();
        AuditLog::record($r->user()->id, 'Announcement: ' . $d['text']);
        Alert::insert(User::pluck('id')->map(fn ($id) => ['user_id' => $id, 'text' => 'Announcement: ' . $d['text'], 'created_at' => $now, 'updated_at' => $now])->all());
        return response()->json(['message' => 'Announcement sent.']);
    }
}
