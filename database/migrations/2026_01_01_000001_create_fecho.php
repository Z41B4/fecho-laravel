<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->rememberToken();
            $table->timestamps();
        });
        Schema::create('clientes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('nome');
            $table->string('email');
            $table->unique(['user_id', 'email']);
            $table->timestamps();
        });
        Schema::create('propostas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cliente_id')->constrained()->cascadeOnDelete();
            $table->string('titulo');
            $table->date('validade');
            $table->json('itens');
            $table->unsignedBigInteger('desconto');
            $table->unsignedBigInteger('total');
            $table->text('observacoes')->nullable();
            $table->string('estado')->default('rascunho');
            $table->string('token', 48)->nullable()->unique();
            $table->timestamp('publicada_em')->nullable();
            $table->timestamp('respondida_em')->nullable();
            $table->text('comentario')->nullable();
            $table->timestamps();
            $table->index(['cliente_id', 'estado']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('propostas');
        Schema::dropIfExists('clientes');
        Schema::dropIfExists('users');
    }
};
