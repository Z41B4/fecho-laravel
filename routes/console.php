<?php

use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

Artisan::command('fecho:preparar', function () {
    if (! config('app.key')) {
        $this->call('key:generate');
    }
})->purpose('Gera a chave apenas na primeira instalação');

Artisan::command('fecho:admin {email}', function () {
    $email = strtolower($this->argument('email'));
    if (! filter_var($email, FILTER_VALIDATE_EMAIL) || User::whereEmail($email)->exists()) {
        $this->error('Use um e-mail válido que ainda não tenha conta.');

        return 1;
    }
    $password = $this->secret('Escolha uma senha com pelo menos 12 caracteres');
    if (strlen((string) $password) < 12 || strlen($password) > 72) {
        return 1;
    }
    $u = new User(['name' => 'Administração', 'email' => $email, 'password' => $password]);
    $u->papel = 'admin';
    $u->save();
    $this->info('Conta de administração criada.');
});

Artisan::command('fecho:token {email}', function () {
    $u = User::whereEmail($this->argument('email'))->whereSuspenso(false)->firstOrFail();
    $this->line($u->createToken('Consulta', ['read'], now()->addDay())->plainTextToken);
});

Artisan::command('fecho:exemplos', function () {
    if (! app()->environment('local') || User::exists()) {
        $this->error('Use uma instalação local sem contas.');

        return 1;
    }
    $dados = [
        ['Lia Ramos', 'Design de marcas e ilustração', 1, 'Identidade visual para sua marca', 'Criação de logotipo, paleta de cores e manual visual. Inclui duas rodadas de ajustes.', 180000, 10],
        ['Caio Melo', 'PHP, Laravel e APIs REST', 2, 'API personalizada em Laravel', 'Construção de API com autenticação, testes automatizados e documentação dos endpoints.', 320000, 15],
        ['Ana Martins', 'Marketing e estratégia digital', 3, 'Estratégia para redes sociais', 'Plano editorial para um mês com análise de público e calendário de publicações.', 95000, 7],
        ['Orla Filmes', 'Produtora independente', 4, 'Edição de vídeo para campanha', 'Precisamos de um vídeo de 90 segundos e três cortes verticais para uma campanha de verão.', 240000, 12],
        ['Café Botânico', 'Cafés especiais', 5, 'Textos para loja virtual', 'Criação de descrições para 15 produtos, revisão da página inicial e texto sobre a história da marca.', 120000, 8],
        ['Estúdio Maré', 'Arquitetura e interiores', 6, 'Fotografia de interiores', 'Ensaio de dois ambientes com tratamento de cor e entrega de 25 fotos em alta resolução.', 190000, 5],
    ];
    $acessos = DB::transaction(function () use ($dados) {
        $acessos = [];
        foreach ($dados as $i => [$name,$habilidades,$categoria,$titulo,$descricao,$valor,$dias]) {
            $papel = $i < 3 ? 'freelancer' : 'empresa';
            $email = $papel.(1 + $i % 3).'@example.com';
            $password = Str::random(18);
            $u = new User(compact('name', 'email', 'password'));
            $u->forceFill(compact('papel', 'habilidades'))->save();
            $u->anuncios()->create(compact('titulo', 'descricao', 'valor', 'dias') + ['categoria_id' => $categoria, 'tipo' => $i < 3 ? 'servico' : 'oportunidade']);
            $acessos[] = "$name  $email  $password";
        }

        return $acessos;
    });
    $this->info('Exemplos fictícios. Guarde os acessos em local privado. As senhas só aparecem agora.');
    foreach ($acessos as $linha) {
        $this->line($linha);
    }
});
