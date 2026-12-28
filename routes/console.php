<?php

use Illuminate\Support\Facades\Artisan;

Artisan::command('fecho:preparar', function () {
    if (! config('app.key')) {
        $this->call('key:generate');
    }
})->purpose('Gera a chave apenas na primeira instalação');
