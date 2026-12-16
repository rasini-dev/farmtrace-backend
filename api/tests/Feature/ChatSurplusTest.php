<?php
namespace Tests\Feature;
use App\Models\{Surplus, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class ChatSurplusTest extends TestCase {
    use RefreshDatabase;
    private function make(string $role, string $n): User { return User::create(['name' => $n, 'email' => "$n@t.test", 'password' => 'password123', 'role' => $role]); }
    public function test_farmers_and_retailers_can_chat_but_farmers_cannot_chat_each_other(): void {
        $f = $this->make('farmer', 'f1'); $f2 = $this->make('farmer', 'f2'); $r = $this->make('retailer', 'r1');
        $this->actingAs($r, 'sanctum')->postJson('/api/messages', ['receiver_id' => $f->id, 'body' => 'Hello'])->assertCreated();
        $this->actingAs($f, 'sanctum')->getJson("/api/messages/{$r->id}")->assertOk()->assertJsonCount(1);
        $this->actingAs($f, 'sanctum')->getJson('/api/chat/partners')->assertOk()->assertJsonCount(1);
        $this->actingAs($f, 'sanctum')->postJson('/api/messages', ['receiver_id' => $f2->id, 'body' => 'Hi'])->assertForbidden();
    }
    public function test_preferences_are_saved_per_user(): void {
        $r = $this->make('retailer', 'r1');
        $this->actingAs($r, 'sanctum')->putJson('/api/me/preferences', ['priority' => 'price', 'organicOnly' => true, 'favourites' => ['Green Farm']])->assertOk();
        $this->assertSame('price', $r->fresh()->preferences['priority']);
        $this->actingAs($r, 'sanctum')->putJson('/api/me/preferences', ['priority' => 'nonsense', 'organicOnly' => true, 'favourites' => []])->assertStatus(422);
    }
    public function test_surplus_can_only_be_claimed_once(): void {
        $f = $this->make('farmer', 'f1'); $r1 = $this->make('retailer', 'r1'); $r2 = $this->make('retailer', 'r2');
        $this->actingAs($f, 'sanctum')->postJson('/api/surplus', ['product_name' => 'Tomato', 'quantity_kg' => 20, 'days_left' => 1, 'price' => 90])->assertCreated();
        $id = Surplus::first()->id;
        $this->actingAs($r1, 'sanctum')->postJson("/api/surplus/$id/claim")->assertOk();
        $this->actingAs($r2, 'sanctum')->postJson("/api/surplus/$id/claim")->assertStatus(409);
    }
}
