<?php
namespace App\Events;
use App\Models\Message;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
/** Sent to both people in a chat over the WebSocket (Laravel Reverb). Harmless if Reverb is not installed. */
class MessageSent implements ShouldBroadcastNow {
    use Dispatchable, InteractsWithSockets, SerializesModels;
    public function __construct(public Message $message) {}
    public function broadcastOn(): array { return [new PrivateChannel('chat.' . $this->message->receiver_id), new PrivateChannel('chat.' . $this->message->sender_id)]; }
    public function broadcastAs(): string { return 'message.sent'; }
    public function broadcastWith(): array { $m = $this->message; return ['id' => $m->id, 'sender_id' => $m->sender_id, 'receiver_id' => $m->receiver_id, 'body' => $m->body, 'created_at' => $m->created_at]; }
}
