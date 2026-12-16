<?php
namespace Tests\Feature;
use App\Events\MessageSent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;
class ProfileTest extends TestCase {
    use RefreshDatabase;
    public function test_profile_update_and_password_change(): void {
        $u = User::create(['name' => 'F', 'email' => 'f@t.test', 'password' => 'password123', 'role' => 'farmer']);
        $this->actingAs($u, 'sanctum')->patchJson('/api/me', ['name' => 'New Name', 'address' => 'Kandy', 'bank_details' => 'BOC test account'])->assertOk()->assertJsonPath('name', 'New Name');
        $this->assertSame('Kandy', $u->fresh()->address);
        $this->actingAs($u, 'sanctum')->putJson('/api/me/password', ['current_password' => 'wrong', 'password' => 'newpassword1', 'password_confirmation' => 'newpassword1'])->assertStatus(422);
        $this->actingAs($u, 'sanctum')->putJson('/api/me/password', ['current_password' => 'password123', 'password' => 'newpassword1', 'password_confirmation' => 'newpassword1'])->assertNoContent();
    }
    public function test_sending_a_message_broadcasts_an_event(): void {
        Event::fake([MessageSent::class]);
        $f = User::create(['name' => 'F', 'email' => 'f@t.test', 'password' => 'password123', 'role' => 'farmer']);
        $r = User::create(['name' => 'R', 'email' => 'r@t.test', 'password' => 'password123', 'role' => 'retailer']);
        $this->actingAs($r, 'sanctum')->postJson('/api/messages', ['receiver_id' => $f->id, 'body' => 'Hello'])->assertCreated();
        Event::assertDispatched(MessageSent::class);
    }
}
