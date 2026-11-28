<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;

class MessageSent implements ShouldBroadcastNow
{
    use InteractsWithSockets;

    public function __construct(public string $conversation, public array $message)
    {
    }

    public function broadcastOn(): array
    {
        return [new PrivateChannel('conversation.'.$this->conversation)];
    }

    public function broadcastAs(): string
    {
        return 'message.sent';
    }
}
