<?php

namespace App\Events;

use App\Models\Conversation;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;

class CallSignal implements ShouldBroadcastNow
{
    use InteractsWithSockets;

    public function __construct(
        public Conversation $conversation,
        public array $payload, // ['type' => 'offer|answer|candidate|hangup|ring', 'from' => id, 'data' => ...]
    ) {}

    public function broadcastOn(): PresenceChannel
    {
        return new PresenceChannel('conversation.' . $this->conversation->id);
    }

    public function broadcastAs(): string
    {
        return 'CallSignal';
    }

    public function broadcastWith(): array
    {
        return $this->payload;
    }
}