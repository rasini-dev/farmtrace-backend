<?php
namespace Tests\Feature;
use App\Models\{Order, Product, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class OrderFlowTest extends TestCase {
    use RefreshDatabase;
    private function setUpData(): array {
        $f = User::create(['name' => 'F', 'email' => 'f@t.test', 'password' => 'password123', 'role' => 'farmer']);
        $r = User::create(['name' => 'R', 'email' => 'r@t.test', 'password' => 'password123', 'role' => 'retailer']);
        return [$f, $r, Product::create(['farmer_id' => $f->id, 'name' => 'Carrots', 'price' => 2.5, 'stock' => 100])];
    }
    public function test_accepting_an_order_reduces_stock(): void {
        [$f, $r, $p] = $this->setUpData();
        $this->actingAs($r, 'sanctum')->postJson('/api/orders', ['product_id' => $p->id, 'quantity_kg' => 40])->assertCreated();
        $this->actingAs($f, 'sanctum')->patchJson('/api/orders/' . Order::first()->id . '/status', ['status' => 'Accepted'])->assertOk();
        $this->assertSame(60, $p->fresh()->stock);
    }
    public function test_cannot_order_more_than_stock(): void {
        [, $r, $p] = $this->setUpData();
        $this->actingAs($r, 'sanctum')->postJson('/api/orders', ['product_id' => $p->id, 'quantity_kg' => 101])->assertStatus(422);
    }
    public function test_roles_are_enforced(): void {
        [$f, $r, $p] = $this->setUpData();
        $this->actingAs($f, 'sanctum')->postJson('/api/orders', ['product_id' => $p->id, 'quantity_kg' => 1])->assertForbidden();
        $this->actingAs($r, 'sanctum')->getJson('/api/admin/stats')->assertForbidden();
    }
    public function test_bank_transfer_payment_delivery_and_rating_flow(): void {
        [$f, $r, $p] = $this->setUpData();
        $this->actingAs($r, 'sanctum')->postJson('/api/orders', ['product_id' => $p->id, 'quantity_kg' => 10, 'payment_method' => 'Bank Transfer'])->assertCreated();
        $id = Order::first()->id;
        $this->actingAs($f, 'sanctum')->patchJson("/api/orders/$id/status", ['status' => 'Accepted'])->assertOk();
        $this->actingAs($r, 'sanctum')->postJson("/api/orders/$id/payment-reference", ['reference' => 'TXN-1001'])->assertOk();
        $this->assertSame('Awaiting confirmation', Order::first()->payment_status);
        $this->actingAs($f, 'sanctum')->postJson("/api/orders/$id/confirm-payment")->assertOk();
        $this->assertSame('Paid', Order::first()->payment_status);
        $this->actingAs($f, 'sanctum')->patchJson("/api/orders/$id/status", ['status' => 'Shipped'])->assertStatus(422);
        $this->actingAs($f, 'sanctum')->patchJson("/api/orders/$id/status", ['status' => 'Shipped', 'driver_name' => 'Sameera', 'driver_phone' => '0771234567', 'vehicle_no' => 'WP-1234', 'eta' => '2:00 PM'])->assertOk();
        $this->actingAs($f, 'sanctum')->patchJson("/api/orders/$id/status", ['status' => 'Delivered'])->assertOk();
        $this->actingAs($r, 'sanctum')->postJson("/api/orders/$id/rating", ['stars' => 5])->assertOk();
        $this->assertSame(5, Order::first()->rating);
        $this->actingAs($r, 'sanctum')->postJson("/api/orders/$id/rating", ['stars' => 4])->assertStatus(422);
    }
    public function test_admin_cancel_restores_stock_and_resolves_disputes(): void {
        [$f, $r, $p] = $this->setUpData();
        $a = User::create(['name' => 'A', 'email' => 'a@t.test', 'password' => 'password123', 'role' => 'admin']);
        $this->actingAs($r, 'sanctum')->postJson('/api/orders', ['product_id' => $p->id, 'quantity_kg' => 20])->assertCreated();
        $id = Order::first()->id;
        $this->actingAs($f, 'sanctum')->patchJson("/api/orders/$id/status", ['status' => 'Accepted'])->assertOk();
        $this->assertSame(80, $p->fresh()->stock);
        $this->actingAs($r, 'sanctum')->postJson("/api/orders/$id/dispute", ['note' => 'Late delivery'])->assertOk();
        $this->actingAs($a, 'sanctum')->postJson("/api/admin/orders/$id/resolve", ['resolution' => 'Farmer apologised'])->assertOk();
        $this->actingAs($a, 'sanctum')->postJson("/api/admin/orders/$id/cancel", ['reason' => 'Customer request'])->assertOk();
        $this->assertSame(100, $p->fresh()->stock);
        $this->assertSame('Rejected', Order::first()->status);
    }
}
