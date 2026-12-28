<?php

namespace App\Events;

use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Contracts\Broadcasting\ShouldRescue;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

class Atualizacao implements ShouldBroadcast, ShouldDispatchAfterCommit, ShouldRescue
{
    public function __construct(public int $negocio) {}

    public function broadcastOn(): array
    {
        return [new PrivateChannel('negocio.'.$this->negocio)];
    }

    public function broadcastAs(): string
    {
        return 'mudou';
    }
}
