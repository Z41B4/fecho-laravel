<?php

use App\Models\Negocio;
use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('negocio.{id}', fn (User $u, $id) => ! $u->suspenso && Negocio::doUsuario($u)->whereKey($id)->exists());
