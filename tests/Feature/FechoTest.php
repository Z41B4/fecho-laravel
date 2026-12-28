<?php

namespace Tests\Feature;

use App\Models\Proposta;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class FechoTest extends TestCase
{
    use RefreshDatabase;

    private function conta(): User
    {
        return User::create(['name' => 'Ana', 'email' => Str::random(10).'@example.com', 'password' => 'apenas-teste']);
    }

    private function dados(User $user): array
    {
        $cliente = $user->clientes()->firstOrCreate(['email' => 'empresa@example.com'], ['nome' => 'Loja A']);

        return [
            'titulo' => 'Página inicial', 'cliente_id' => $cliente->id, 'validade' => today()->toDateString(),
            'itens' => [
                ['descricao' => 'Layouts', 'quantidade' => 3, 'preco' => '10,15'],
                ['descricao' => 'Fotos', 'quantidade' => 2, 'preco' => '1.5'],
            ],
            'desconto' => '1,20',
        ];
    }

    private function rascunho(User $user): Proposta
    {
        $this->actingAs($user)->post('/propostas', $this->dados($user))->assertSessionHasNoErrors();

        return $user->propostas()->firstOrFail();
    }

    private function compartilhar(Proposta $p): string
    {
        $this->post("/propostas/{$p->id}/publicar")->assertSessionHasNoErrors();

        return '/p/'.$p->refresh()->token;
    }

    public function test_login_e_logout(): void
    {
        $this->get('/')->assertOk();
        $this->get('/orcamentos')->assertRedirect('/entrar');
        $this->post('/cadastro', [
            'papel' => 'freelancer', 'name' => 'Bia', 'email' => 'Bia@example.com', 'password' => 'teste-12345', 'password_confirmation' => 'teste-12345',
        ])->assertRedirect('/');
        $this->assertAuthenticated();
        $this->post('/sair')->assertRedirect('/entrar');
        $this->assertGuest();
        $this->post('/entrar', ['email' => 'bia@example.com', 'password' => 'senha-errada'])->assertSessionHasErrors('email');
        $this->post('/entrar', ['email' => 'bia@example.com', 'password' => 'teste-12345'])->assertRedirect('/');
        $this->assertAuthenticated();
    }

    public function test_total_recalculado_e_estado_protegido(): void
    {
        $user = $this->conta();
        $this->actingAs($user)->post('/propostas', $this->dados($user) + ['total' => 1, 'estado' => 'aprovada', 'token' => 'x'])->assertRedirect();
        $p = Proposta::firstOrFail();
        $this->assertSame(3225, $p->total);
        $this->assertSame('rascunho', $p->estado);
        $this->assertNull($p->token);
        $this->get('/propostas/'.$p->id)->assertOk()->assertSee('R$ 32,25');
    }

    public function test_desconto_invalido_e_precos_fracionarios(): void
    {
        $user = $this->conta();
        $dados = $this->dados($user);
        $dados['desconto'] = '33,45';
        $this->actingAs($user)->post('/propostas', $dados)->assertSessionHasErrors('desconto');
        $dados['itens'][0]['preco'] = '0,001';
        $this->post('/propostas', $dados)->assertSessionHasErrors('itens');
        $this->assertDatabaseCount('propostas', 0);
    }

    public function test_contas_nao_compartilham_dados(): void
    {
        $ana = $this->conta();
        $p = $this->rascunho($ana);
        $dados = $this->dados($ana);
        $this->actingAs($this->conta())->get('/orcamentos')->assertDontSee($p->titulo);
        $this->get('/clientes')->assertDontSee('Loja A');
        $this->get('/propostas?q=Loja')->assertDontSee('Loja A');
        $this->get('/propostas/'.$p->id)->assertNotFound();
        $this->post('/propostas/'.$p->id.'/publicar')->assertNotFound();
        $this->post('/propostas', $dados)->assertSessionHasErrors('cliente_id');
    }

    public function test_edicao_exige_cancelar_link_e_link_antigo_nao_volta(): void
    {
        $user = $this->conta();
        $p = $this->rascunho($user);
        $link = $this->compartilhar($p);
        $dados = $this->dados($user);
        $dados['titulo'] = 'Nova versão';
        $this->put('/propostas/'.$p->id, $dados)->assertConflict();
        $this->post('/propostas/'.$p->id.'/revogar')->assertRedirect();
        $this->put('/propostas/'.$p->id, $dados)->assertRedirect();
        $novo = $this->compartilhar($p);
        $this->assertNotSame($link, $novo);
        $this->get($link)->assertNotFound();
        $this->post($link, ['estado' => 'aprovada'])->assertConflict();
        $this->get($novo)->assertSee('Nova versão');
    }

    public function test_resposta_unica_inclusive_sem_login(): void
    {
        $user = $this->conta();
        $p = $this->rascunho($user);
        $link = $this->compartilhar($p);
        $this->post('/sair');
        $this->get($link)->assertOk()->assertDontSee('empresa@example.com')->assertSee('Aprovar proposta');
        $this->post($link, ['estado' => 'aprovada', 'comentario' => '<script>alert(1)</script>'])->assertRedirect($link);
        $this->post($link, ['estado' => 'recusada'])->assertConflict();
        $this->get($link)->assertSee('Aprovada')->assertDontSee('<script>alert(1)</script>', false);
        $this->assertSame('aprovada', $p->refresh()->estado);
        $this->actingAs($user)->post('/propostas/'.$p->id.'/revogar')->assertConflict();
        $this->get('/orcamentos')->assertViewHas('valor', 3225);
    }

    public function test_prazo_termina_a_meia_noite_de_sao_paulo(): void
    {
        $user = $this->conta();
        $p = $this->rascunho($user);
        $link = $this->compartilhar($p);
        $this->travelTo(today()->endOfDay());
        $this->get($link)->assertSee('Aprovar proposta');
        $this->travelTo(today()->addDay());
        $this->get($link)->assertSee('Expirada')->assertDontSee('Aprovar proposta');
        $this->post($link, ['estado' => 'aprovada'])->assertConflict();
        $this->get('/propostas?estado=expirada')->assertSee($p->titulo);
        $this->get('/propostas?estado=aguardando')->assertDontSee($p->titulo);
    }

    public function test_proposta_recusada_fica_fora_do_valor_aprovado(): void
    {
        $user = $this->conta();
        $p = $this->rascunho($user);
        $link = $this->compartilhar($p);
        $this->post($link, ['estado' => 'recusada'])->assertRedirect();
        $this->get('/orcamentos')->assertViewHas('valor', 0)->assertViewHas('pendente', 0)->assertSee('Recusada');
    }

    public function test_exemplos_so_em_conta_vazia(): void
    {
        $this->actingAs($this->conta())->post('/exemplos')->assertRedirect();
        $this->post('/exemplos')->assertConflict();
        $this->assertDatabaseCount('propostas', 12);
        $this->get('/orcamentos')->assertSee('R$ 14.450,00')->assertSee('R$ 15.900,00');
    }
}
