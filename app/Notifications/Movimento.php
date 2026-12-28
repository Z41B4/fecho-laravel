<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class Movimento extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $negocio, public string $titulo, public string $acao)
    {
        $this->afterCommit();
    }

    public function via(object $destino): array
    {
        return ['database'];
    }

    public function toArray(object $destino): array
    {
        return ['negocio' => $this->negocio, 'titulo' => $this->titulo, 'acao' => $this->acao];
    }
}
