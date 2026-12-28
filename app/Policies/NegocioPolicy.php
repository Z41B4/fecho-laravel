<?php

namespace App\Policies;

use App\Models\Negocio;
use App\Models\User;

class NegocioPolicy
{
    public function view(User $user, Negocio $negocio): bool
    {
        return ! $user->suspenso && in_array($user->id, [$negocio->empresa_id, $negocio->freelancer_id], true);
    }
}
