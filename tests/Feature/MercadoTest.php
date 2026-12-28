<?php

namespace Tests\Feature;

use App\Models\Anuncio;
use App\Models\Negocio;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class MercadoTest extends TestCase
{
    use RefreshDatabase;

    private User $empresa;

    private User $free;

    private function pessoa(string $papel): User
    {
        $u = new User(['name' => Str::random(8), 'email' => Str::random(9).'@example.com', 'password' => 'teste-1234']);
        $u->papel = $papel;
        $u->save();

        return $u;
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->empresa = $this->pessoa('empresa');
        $this->free = $this->pessoa('freelancer');
    }

    private function publicar(User $u): Anuncio
    {
        $this->actingAs($u)->post('/publicar', [
            'titulo' => 'Desenho de marca', 'descricao' => 'Manual de marca com revisão', 'valor' => '1500,10',
            'dias' => 7, 'categoria_id' => 1, 'user_id' => 90, 'tipo' => 'forjado',
        ])->assertSessionHasNoErrors()->assertRedirect();

        return $u->anuncios()->latest('id')->firstOrFail();
    }

    public function test_cadastro_protegido_e_paineis_separados(): void
    {
        $this->post('/cadastro', ['papel' => 'admin', 'name' => 'Teste', 'email' => 'admin@example.com', 'password' => 'teste-123', 'password_confirmation' => 'teste-123'])->assertSessionHasErrors('papel');
        $this->actingAs($this->free)->get('/')->assertOk()->assertSee('Publicar serviço');
        $this->get('/gestao')->assertForbidden();
        $this->actingAs($this->empresa)->get('/')->assertOk()->assertSee('Publicar oportunidade');
        $this->get('/orcamentos')->assertForbidden();
        $this->get('/perfil')->assertOk();
        $this->post('/perfil', ['name' => 'Café', 'papel' => 'admin', 'portfolio' => 'javascript:alert(1)'])->assertSessionHasErrors('portfolio');
    }

    public function test_contratacao_direta_recalcula_valor_e_protege_contrato(): void
    {
        $a = $this->publicar($this->free);
        $this->assertSame('servico', $a->tipo);
        $url = "/anuncios/$a->id/negociar";
        $this->post($url, ['acao' => 'contratar'])->assertForbidden();
        $this->actingAs($this->pessoa('freelancer'))->post($url, ['acao' => 'contratar'])->assertForbidden();
        $this->actingAs($this->empresa)->post($url, ['acao' => 'contratar', 'valor' => '1', 'dias' => 1])->assertRedirect();
        $this->post($url, ['acao' => 'contratar'])->assertRedirect();
        $n = Negocio::sole();
        $this->assertEquals([150010, 7, 'contratado'], [$n->valor, $n->dias, $n->estado]);
        $this->get("/contratos/$n->id")->assertOk()->assertSee('R$ 1.500,10');
        $this->get("/mesa/$n->id")->assertOk();
        $this->assertSame('aberto', $a->refresh()->estado);
        $terceiro = $this->pessoa('empresa');
        $this->actingAs($terceiro);
        foreach (["/mesa/$n->id", "/mesa/$n->id/historico", "/contratos/$n->id"] as $rota) {
            $this->get($rota)->assertForbidden();
        }
        $this->post("/mesa/$n->id", ['acao' => 'mensagem', 'texto' => 'x'])->assertForbidden();
        $this->getJson("/api/v1/negocios/$n->id")->assertForbidden();
        $this->getJson('/api/v1/negocios')->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_vaga_tem_um_vencedor_com_teto_e_versao(): void
    {
        $a = $this->publicar($this->empresa);
        $this->assertSame('oportunidade', $a->tipo);
        $url = "/anuncios/$a->id/negociar";
        $dados = ['acao' => 'ofertar', 'dias' => 5, 'valor' => '1400'];
        $this->actingAs($this->free)->post($url, ['acao' => 'contratar'])->assertForbidden();
        $this->post($url, ['valor' => '1500,11'] + $dados)->assertSessionHasErrors('valor');
        $this->assertDatabaseCount('negocios', 0);
        $this->post($url, $dados)->assertRedirect();
        $n = Negocio::sole();
        $mesa = "/mesa/$n->id";
        $this->post($mesa, ['acao' => 'aceitar', 'versao' => 1])->assertForbidden();
        $this->actingAs($this->pessoa('freelancer'))->post($url, $dados)->assertRedirect();
        $this->actingAs($this->empresa)->post($mesa, ['versao' => 1, 'valor' => '1200,99'] + $dados)->assertRedirect();
        $this->actingAs($this->free)->post($mesa, ['acao' => 'aceitar', 'versao' => 1])->assertConflict();
        $this->post($mesa, ['acao' => 'aceitar', 'versao' => 2])->assertRedirect();
        $this->assertSame(120099, $n->refresh()->contrato['valor']);
        $this->assertSame('preenchido', $a->refresh()->estado);
        $outro = Negocio::where('id', '!=', $n->id)->firstOrFail();
        $this->assertSame('encerrado', $outro->estado);
        $this->actingAs($this->empresa)->post("/mesa/$outro->id", ['acao' => 'aceitar', 'versao' => 1])->assertConflict();
        $this->assertSame(1, Negocio::whereNotNull('aceito_em')->count());
        $this->assertSame(3, $n->registros()->count());
    }

    public function test_servico_contraproposta_entrega_ajustes_pagamento_e_avaliacoes(): void
    {
        $a = $this->publicar($this->free);
        $this->actingAs($this->empresa)->post("/anuncios/$a->id/negociar", ['acao' => 'ofertar', 'dias' => 8, 'valor' => '1222,33'])->assertRedirect();
        $n = Negocio::sole();
        $mesa = "/mesa/$n->id";
        $this->actingAs($this->free)->post($mesa, ['acao' => 'aceitar', 'versao' => 1])->assertRedirect();
        $this->post($mesa.'/avaliar', ['nota' => 5, 'texto' => 'bom'])->assertConflict();
        $this->post($mesa, ['acao' => 'aprovar', 'versao' => 2])->assertConflict();
        $this->post($mesa, ['acao' => 'iniciar', 'versao' => 2])->assertRedirect();
        $this->post($mesa, ['acao' => 'entregar', 'versao' => 3, 'texto' => 'Entreguei'])->assertRedirect();
        $this->actingAs($this->empresa)->post($mesa, ['acao' => 'ajustes', 'versao' => 4, 'texto' => 'Outra cor'])->assertRedirect();
        $this->actingAs($this->free)->post($mesa, ['acao' => 'entregar', 'versao' => 5, 'texto' => 'Revisão'])->assertRedirect();
        $this->actingAs($this->empresa)->post($mesa, ['acao' => 'aprovar', 'versao' => 6])->assertRedirect();
        $this->post($mesa, ['acao' => 'aprovar', 'versao' => 6])->assertConflict();
        $this->assertNotNull($n->refresh()->pago_em);
        foreach ([$this->empresa, $this->free, $this->free] as $u) {
            $this->actingAs($u)->post($mesa.'/avaliar', ['nota' => 5, 'texto' => 'Muito bom'])->assertRedirect();
            $this->get('/')->assertViewHas('pago', 122233);
        }
        $this->assertDatabaseCount('avaliacoes', 2);
        $this->get('/profissionais?nota=5&ate=1600')->assertOk()->assertSee('5,0');
    }

    public function test_mensagens_favoritos_e_recusa(): void
    {
        $a = $this->publicar($this->free);
        $this->actingAs($this->empresa)->post("/anuncios/$a->id/salvar")->assertRedirect();
        $this->get('/salvos')->assertOk()->assertSee($a->titulo);
        $this->post("/anuncios/$a->id/negociar", ['acao' => 'mensagem', 'texto' => 'Olá'])->assertRedirect();
        $n = Negocio::sole();
        $this->post("/mesa/$n->id", ['acao' => 'ofertar', 'valor' => '1200', 'dias' => 8, 'versao' => 0])->assertRedirect();
        $this->actingAs($this->free)->get("/mesa/$n->id/historico")->assertOk()->assertJsonPath('versao', 1);
        $this->post("/mesa/$n->id", ['acao' => 'recusar', 'versao' => 1])->assertRedirect();
        $this->assertSame('recusado', $n->refresh()->estado);
        $this->assertNull($n->contrato);
    }

    public function test_administracao_e_suspensao(): void
    {
        $a = $this->publicar($this->free);
        $this->actingAs($this->empresa)->post("/anuncios/$a->id/chamados", ['motivo' => 'Verificar'])->assertRedirect();
        $this->actingAs($this->pessoa('admin'))->get('/gestao')->assertOk()->assertSee('Verificar');
        $this->post('/gestao/usuarios/'.$this->free->id)->assertRedirect();
        $this->get('/servicos')->assertDontSee($a->titulo);
        $this->actingAs($this->free->refresh())->get('/')->assertRedirect('/entrar');
    }

    public function test_entrega_privada_e_versao_imutavel_do_contrato(): void
    {
        Storage::fake('local');
        $a = $this->publicar($this->free);
        $this->actingAs($this->empresa)->post("/anuncios/$a->id/negociar", ['acao' => 'contratar']);
        $n = Negocio::sole();
        $this->actingAs($this->free)->post("/mesa/$n->id", ['acao' => 'iniciar', 'versao' => 1])->assertRedirect();
        $this->post("/mesa/$n->id", [
            'acao' => 'entregar', 'versao' => 2, 'texto' => 'Segue a versão final',
            'arquivo' => UploadedFile::fake()->create('marca.pdf', 42, 'application/pdf'),
        ])->assertRedirect();
        $registro = $n->registros()->whereNotNull('arquivo')->sole();
        $link = "/arquivos/$registro->id";
        $this->actingAs($this->empresa)->get($link)->assertDownload();
        $this->actingAs($this->pessoa('empresa'))->get($link)->assertForbidden();
        $this->free->update(['name' => 'Outro nome']);
        $this->actingAs($this->empresa)->get("/contratos/$n->id")->assertDontSee('Outro nome');
    }

    public function test_api_sanctum_recusa_anonimo_e_token_de_suspenso(): void
    {
        $this->getJson('/api/v1/anuncios')->assertUnauthorized();
        $token = $this->empresa->createToken('teste', ['read'])->plainTextToken;
        $this->withToken($token)->getJson('/api/v1/anuncios')->assertOk();
        $this->empresa->forceFill(['suspenso' => true])->save();
        auth()->forgetGuards();
        $this->withToken($token)->getJson('/api/v1/anuncios')->assertForbidden();
    }
}
