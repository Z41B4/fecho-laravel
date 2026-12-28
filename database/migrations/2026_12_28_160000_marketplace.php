<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->string('papel', 24)->default('freelancer');
            $t->string('habilidades')->nullable();
            $t->text('bio')->nullable();
            $t->string('portfolio', 500)->nullable();
            $t->string('foto')->nullable();
            $t->boolean('suspenso')->default(false);
        });
        Schema::create('categorias', function (Blueprint $t) {
            $t->id();
            $t->string('nome', 50)->unique();
            $t->boolean('ativa')->default(true);
        });
        foreach (['Design', 'Tecnologia', 'Marketing', 'Vídeo', 'Redação', 'Fotografia'] as $nome) {
            DB::table('categorias')->insert(compact('nome'));
        }
        Schema::create('anuncios', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained();
            $t->foreignId('categoria_id')->constrained();
            $t->string('tipo', 20);
            $t->string('titulo');
            $t->text('descricao');
            $t->unsignedBigInteger('valor');
            $t->unsignedSmallInteger('dias');
            $t->string('estado', 20)->default('aberto');
            $t->timestamps();
            $t->index(['tipo', 'estado', 'categoria_id']);
        });
        Schema::create('favoritos', function (Blueprint $t) {
            $t->foreignId('user_id')->constrained();
            $t->foreignId('anuncio_id')->constrained();
            $t->primary(['user_id', 'anuncio_id']);
        });
        Schema::create('negocios', function (Blueprint $t) {
            $t->id();
            $t->foreignId('anuncio_id')->constrained();
            $t->foreignId('empresa_id')->constrained('users');
            $t->foreignId('freelancer_id')->constrained('users');
            $t->foreignId('autor_id')->nullable()->constrained('users');
            $t->string('estado', 24)->default('conversa');
            $t->unsignedInteger('versao')->default(0);
            $t->unsignedBigInteger('valor');
            $t->unsignedSmallInteger('dias');
            $t->timestamp('aceito_em')->nullable();
            $t->json('contrato')->nullable();
            $t->timestamp('pago_em')->nullable();
            $t->timestamps();
            $t->index(['anuncio_id', 'estado']);
        });
        Schema::create('registros', function (Blueprint $t) {
            $t->id();
            $t->foreignId('negocio_id')->constrained();
            $t->foreignId('user_id')->constrained();
            $t->string('acao', 40);
            $t->text('texto')->nullable();
            $t->unsignedBigInteger('valor')->nullable();
            $t->unsignedSmallInteger('dias')->nullable();
            $t->string('arquivo')->nullable();
            $t->timestamps();
            $t->index(['negocio_id', 'id']);
        });
        Schema::create('avaliacoes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('negocio_id')->constrained();
            $t->foreignId('user_id')->constrained();
            $t->foreignId('destino_id')->constrained('users');
            $t->unsignedTinyInteger('nota');
            $t->text('texto');
            $t->timestamps();
            $t->unique(['negocio_id', 'user_id']);
        });
        Schema::create('chamados', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained();
            $t->foreignId('anuncio_id')->constrained();
            $t->foreignId('negocio_id')->nullable()->constrained();
            $t->text('motivo');
            $t->text('resposta')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['chamados', 'avaliacoes', 'registros', 'negocios', 'favoritos', 'anuncios', 'categorias'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['papel', 'habilidades', 'bio', 'portfolio', 'foto', 'suspenso']));
    }
};
