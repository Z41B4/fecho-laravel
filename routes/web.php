<?php

use App\Http\Controllers\ContaController;
use App\Http\Controllers\PainelController;
use App\Http\Controllers\PropostaController;
use App\Http\Controllers\RespostaController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::view('/entrar', 'conta', ['cadastro' => false])->name('login');
    Route::view('/cadastro', 'conta', ['cadastro' => true])->name('cadastro');
    Route::post('/entrar', [ContaController::class, 'entrar'])->middleware('throttle:10,1');
    Route::post('/cadastro', [ContaController::class, 'cadastrar'])->middleware('throttle:6,1');
});

Route::middleware('auth')->group(function () {
    Route::post('/sair', [ContaController::class, 'sair'])->name('sair');
});
require __DIR__.'/mercado.php';
Route::middleware(['auth', 'can:orcamentos'])->group(function () {
    Route::get('/orcamentos', [PainelController::class, 'inicio'])->name('orcamentos');
    Route::post('/exemplos', [PainelController::class, 'exemplos'])->name('exemplos');
    Route::get('/clientes', [PainelController::class, 'clientes'])->name('clientes');
    Route::post('/clientes', [PainelController::class, 'adicionar'])->name('clientes.salvar');
    Route::controller(PropostaController::class)->prefix('propostas')->name('propostas.')->group(function () {
        Route::get('/', 'listar')->name('lista');
        Route::get('/nova', 'formulario')->name('nova');
        Route::post('/', 'salvar')->name('salvar');
        Route::get('/{id}', 'ver')->whereNumber('id')->name('ver');
        Route::get('/{id}/editar', 'formulario')->whereNumber('id')->name('editar');
        Route::put('/{id}', 'salvar')->whereNumber('id')->name('atualizar');
        Route::post('/{id}/publicar', 'publicar')->whereNumber('id')->name('publicar');
        Route::post('/{id}/revogar', 'revogar')->whereNumber('id')->name('revogar');
    });
});

Route::get('/p/{token}', [RespostaController::class, 'ver'])->name('publica');
Route::post('/p/{token}', [RespostaController::class, 'responder'])->middleware('throttle:15,1')->name('responder');
