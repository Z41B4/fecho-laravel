<?php

use App\Http\Controllers\GestaoController as Gestao;
use App\Http\Controllers\MercadoController as Mercado;
use App\Http\Controllers\NegocioController as Mesa;
use Illuminate\Support\Facades\Route;

Route::get('/', [Mercado::class, 'inicio'])->name('inicio');
Route::get('/servicos', [Mercado::class, 'catalogo'])->name('servicos');
Route::get('/oportunidades', [Mercado::class, 'catalogo'])->name('oportunidades');
Route::get('/profissionais', [Mercado::class, 'profissionais'])->name('profissionais');
Route::get('/perfis/{user}', [Mercado::class, 'perfil']);
Route::get('/fotos/{user}', [Mercado::class, 'foto']);
Route::get('/anuncios/{anuncio}', [Mercado::class, 'ver']);

Route::middleware('auth')->group(function () {
    Route::post('/anuncios/{anuncio}/encerrar', [Mercado::class, 'encerrar']);
    Route::middleware('can:participar')->group(function () {
        Route::get('/meus', [Mercado::class, 'catalogo'])->name('meus');
        Route::get('/salvos', [Mercado::class, 'catalogo'])->name('salvos');
        Route::get('/publicar', [Mercado::class, 'novo']);
        Route::post('/publicar', [Mercado::class, 'publicar'])->middleware('throttle:20,1');
        Route::post('/anuncios/{anuncio}/salvar', [Mercado::class, 'salvar']);
        Route::view('/perfil', 'mercado.editar');
        Route::post('/perfil', [Mercado::class, 'atualizar']);
        Route::get('/avisos', [Gestao::class, 'avisos']);
        Route::post('/anuncios/{anuncio}/chamados', [Gestao::class, 'chamado'])->middleware('throttle:6,1');
        Route::post('/anuncios/{anuncio}/negociar', [Mesa::class, 'abrir'])->middleware('throttle:30,1');
        foreach (['negociacoes', 'contratos', 'mensagens'] as $modo) {
            Route::get('/'.$modo, [Mesa::class, 'listar'])->name($modo);
        }
        Route::get('/mesa/{negocio}', [Mesa::class, 'ver']);
        Route::post('/mesa/{negocio}', [Mesa::class, 'agir'])->middleware('throttle:60,1');
        Route::post('/mesa/{negocio}/avaliar', [Mesa::class, 'avaliar']);
        Route::get('/mesa/{negocio}/historico', [Mesa::class, 'historico']);
        Route::get('/contratos/{negocio}', [Mesa::class, 'contrato']);
        Route::get('/arquivos/{registro}', [Mesa::class, 'arquivo']);
    });
    Route::middleware('can:administrar')->prefix('gestao')->group(function () {
        Route::get('/', [Gestao::class, 'painel']);
        Route::post('/categorias', [Gestao::class, 'categoria']);
        Route::post('/categorias/{categoria}', [Gestao::class, 'alternar']);
        Route::post('/usuarios/{user}', [Gestao::class, 'conta']);
        Route::post('/chamados/{chamado}',[Gestao::class, 'resolver']);
    });
});
