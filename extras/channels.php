<?php
use Illuminate\Support\Facades\Broadcast;
// A user may only listen to their own chat channel.
Broadcast::channel('chat.{id}', fn ($user, $id) => (int) $user->id === (int) $id);
