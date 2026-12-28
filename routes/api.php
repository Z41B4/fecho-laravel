<?php

use App\Models\Anuncio;
use App\Models\Negocio;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum', 'can:participar', 'throttle:60,1'])->prefix('v1')->group(function () {
    Route::get('anuncios', fn () => Anuncio::visiveis()->latest('id')->paginate(20));
    Route::get('negocios', fn (Request $r) => Negocio::doUsuario($r->user())->latest('id')->paginate(20));
    Route::get('negocios/{negocio}', function (Negocio $negocio) {
        abort_unless(request()->user()->can('view', $negocio), 403);

        return $negocio->load('registros');
    });
});
