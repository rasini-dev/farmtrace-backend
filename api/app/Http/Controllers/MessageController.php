<?php
namespace App\Http\Controllers;
use App\Events\MessageSent;
use App\Models\Message;
use App\Models\Order;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
class MessageController extends Controller {
    /** People I can talk to: anyone I traded with or already chatted with, newest chat first. */
    public function partners(Request $r) {
        $me = $r->user()->id;
        $ids = Order::where('retailer_id', $me)->pluck('farmer_id')->merge(Order::where('farmer_id', $me)->pluck('retailer_id'))
            ->merge(Message::where('sender_id', $me)->pluck('receiver_id'))->merge(Message::where('receiver_id', $me)->pluck('sender_id'))->unique()->values();
        return User::whereIn('id', $ids)->get(['id', 'name', 'business_name', 'role'])->map(function ($u) use ($me) {
            $last = Message::where(fn ($q) => $q->where('sender_id', $me)->where('receiver_id', $u->id))->orWhere(fn ($q) => $q->where('sender_id', $u->id)->where('receiver_id', $me))->latest('id')->first();
            return ['id' => $u->id, 'name' => $u->name, 'business_name' => $u->business_name, 'role' => $u->role, 'last' => $last?->body, 'last_at' => $last?->created_at];
        })->sortByDesc('last_at')->values();
    }
    public function index(Request $r, User $user) {
        $me = $r->user()->id;
        return Message::where(fn ($q) => $q->where('sender_id', $me)->where('receiver_id', $user->id))->orWhere(fn ($q) => $q->where('sender_id', $user->id)->where('receiver_id', $me))->orderBy('id')->limit(300)->get();
    }
    public function store(Request $r) {
        $d = $r->validate(['receiver_id' => ['required', 'exists:users,id', Rule::notIn([$r->user()->id])], 'body' => 'required|string|max:1000']);
        $roles = [$r->user()->role, User::findOrFail($d['receiver_id'])->role];
        abort_unless(in_array('admin', $roles, true) || (in_array('farmer', $roles, true) && in_array('retailer', $roles, true)), 403, 'You can chat with farmers (retailers) or retailers (farmers) only.');
        $m = Message::create($d + ['sender_id' => $r->user()->id]);
        try { event(new MessageSent($m)); } catch (\Throwable $e) { report($e); }
        return response()->json($m, 201);
    }
}
