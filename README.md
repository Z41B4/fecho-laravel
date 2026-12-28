# Fecho 2.0 · Marketplace de serviços

Uma empresa pode contratar um serviço já publicado ou anunciar uma oportunidade com orçamento máximo. O freelancer escolhe as vagas de interesse, negocia preço e prazo e envia o trabalho pelo próprio Fecho.

[Cadastro](docs/v2/cadastro.png) · [Empresa](docs/v2/empresa.png) · [Freelancer](docs/v2/freelancer.png) · [Negociação](docs/v2/negociacao.png) · [Contrato](docs/v2/contrato.png) · [Celular](docs/v2/celular.png)

![Página inicial do Fecho com serviços de freelancers e vagas de empresas](docs/v2/mural.png)

Projeto de estudo em Laravel 13, PHP 8.3, Blade e JavaScript. As fontes e ilustrações SVG estão no projeto. A interface não exige Node. O banco padrão é SQLite, com suporte a MySQL 8.4.

## Instalar em paralelo no Ubuntu com Nginx

Use a pasta extraída do ZIP. O instalador espera PHP 8.3, Composer 2, Nginx ativo, usuário de serviço www-data e o socket padrão do PHP-FPM 8.3. Se faltarem pacotes, confira o que o apt propõe antes de confirmar.

```bash
sudo apt install php8.3-fpm php8.3-cli php8.3-sqlite3 php8.3-xml php8.3-curl php8.3-mbstring curl unzip
sudo systemctl enable --now php8.3-fpm
sudo systemctl start nginx
```

**Escolha uma das duas opções para a instalação inicial.** Rode como usuário comum. Para acesso exclusivo pelo computador, use `bash instalar.sh`. Para incluir o endereço IPv4 do computador na rede local, passe esse endereço como argumento. Um exemplo para uma máquina com o IP 172.16.0.235 é `bash instalar.sh 172.16.0.235`.

O script gera uma instalação nova em `/var/www/fecho-2`, com banco e sessão próprios. Ele valida a porta 9019 e os caminhos, prepara a aplicação e usa sudo para instalar os arquivos e habilitar `/etc/nginx/sites-available/fecho2.conf`. O Nginx só é recarregado após a validação da configuração. O script não importa dados nem altera a pasta do Fecho 1. O arquivo de configuração fica em [deploy/fecho2.conf](deploy/fecho2.conf).

Acesse [127.0.0.1:9019](http://127.0.0.1:9019) ou o endereço de rede informado. O instalador não altera o firewall. Em outro dispositivo, o acesso depende da rede e da liberação da porta TCP 9019. Use HTTP apenas em rede confiável e com dados fictícios.

### Roteiro de demonstração em dois navegadores

O instalador cria seis contas fictícias com senhas aleatórias que aparecem uma vez no terminal. Guarde as senhas sem compartilhá-las em prints. Também é possível cadastrar duas contas próprias.

1. Entre como empresa em uma janela normal e como freelancer em uma janela anônima. As duas janelas devem usar a mesma instalação.
2. Na empresa, escolha **Publicar oportunidade**. Cadastre uma integração com teto de R$ 3.500 e prazo de 10 dias. Digite o valor como `3500` ou `3500,00`.
3. No freelancer, abra **Oportunidades**, encontre o anúncio e proponha R$ 3.200. A empresa acompanha as propostas pelo anúncio, pela aba **Negociações** ou pelo sino.
4. Na empresa, faça uma contraproposta de R$ 3.000 em 12 dias. Volte ao freelancer, atualize as condições e aceite. Abra **Ver contrato** para imprimir ou salvar em PDF.
5. O freelancer inicia o trabalho e envia a entrega. A empresa pede ajustes ou aprova. Após a aprovação, o painel registra o pagamento simulado e ambos podem publicar uma avaliação.
6. Para testar o caminho inverso, publique um serviço como freelancer. Na empresa, abra **Serviços** e escolha **Contratar serviço**, **Fazer contraproposta** ou **Conversar**.

As abas **Negociações** e **Contratos** separam o que está em discussão do que foi aceito. O ícone de conversa reúne os dois históricos. O menu do avatar dá acesso ao perfil, aos salvos e, para freelancers, aos orçamentos por link da versão anterior.

### Administração e manutenção

Para criar uma conta administrativa, escolha um e-mail ainda sem cadastro. A senha é solicitada pelo terminal. O cadastro público só aceita empresa ou freelancer.

```bash
cd /var/www/fecho-2
php8.3 artisan fecho:admin admin@example.com
```

A administração permite suspender ou reativar usuários, fechar anúncios, controlar categorias e responder a denúncias e pedidos de mediação. As respostas aparecem em **Avisos**. A mediação não cancela contratos nem transfere dinheiro.

Para desativar somente a versão 2, mantenha o banco e remova apenas o link deste site.

```bash
sudo unlink /etc/nginx/sites-enabled/fecho2.conf
sudo nginx -t && sudo systemctl reload nginx
```

Para reativar, recrie o link e valide a configuração.

```bash
sudo ln -s /etc/nginx/sites-available/fecho2.conf /etc/nginx/sites-enabled/
sudo nginx -t && sudo systemctl reload nginx
```

## Desenvolvimento local

Esta alternativa roda sem o instalador, em uma pasta de desenvolvimento com PHP 8.3.6 ou superior de 64 bits e Composer 2. Use outra porta se a 9019 estiver em uso.

```bash
composer install
composer setup
php artisan fecho:exemplos
php artisan serve --host=127.0.0.1 --port=9019
```

O comando de exemplos é opcional, funciona em ambiente local e exige um banco sem usuários. Para usar MySQL, habilite pdo_mysql, crie uma base vazia e configure DB_CONNECTION=mysql, DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME e DB_PASSWORD em .env antes de migrar a base. A instalação padrão usa SQLite e mantém pdo_sqlite como requisito.

### Regras de negócio

- [Mesa](app/Services/Mesa.php) bloqueia primeiro o anúncio, depois a negociação, dentro de uma transação. A versão enviada pelo formulário permite detectar propostas antigas. Uma mensagem comum não altera a versão dos termos.
- Só a contraparte aceita a última oferta. Vagas têm teto de preço e um vencedor. O aceite encerra as demais negociações daquela vaga. Serviços podem ter contratos com empresas diferentes.
- O contrato guarda uma cópia do escopo, nomes, preço, prazo, data de entrega e condições da oferta aceita. Os valores são armazenados em centavos inteiros.
- Apenas os participantes têm acesso ao chat, contrato e arquivos de entrega. Cada lado avalia a contraparte uma única vez após a conclusão.
- O perfil aceita uma imagem e um link de portfólio. As entregas aceitam texto e um arquivo JPEG, PNG, WebP ou PDF por envio, até 1.800 KB.

### API e atualizações

A API de leitura usa Laravel Sanctum. Gere um token de 24 horas no terminal com `php artisan fecho:token email-da-conta`. Use o cabeçalho `Authorization: Bearer SEU_TOKEN` e `Accept: application/json`.

| Método | Rota | Resultado |
| --- | --- | --- |
| GET | /api/v1/anuncios | Anúncios abertos |
| GET | /api/v1/negocios | Negociações e contratos do usuário |
| GET | /api/v1/negocios/{id} | Detalhes e histórico de uma negociação própria |

Na configuração padrão, o navegador busca novidades a cada quatro segundos na conversa ativa. Notificações são gravadas no banco pela fila síncrona. Para processar em segundo plano, configure `QUEUE_CONNECTION=database` e mantenha `php artisan queue:work` em execução.

Para usar WebSockets localmente, defina no .env as variáveis abaixo. Gere a chave e o segredo separadamente com `openssl rand -hex 24`. Inicie `php artisan reverb:start --host=127.0.0.1 --port=18080` em outro terminal. O canal privado sinaliza mudanças e cada navegador busca os dados após autorização. O exemplo pressupõe acesso na mesma máquina.

```dotenv
BROADCAST_CONNECTION=reverb
REVERB_APP_ID=fecho
REVERB_APP_KEY=SUBSTITUA_PELA_CHAVE
REVERB_APP_SECRET=SUBSTITUA_PELO_SEGREDO
REVERB_HOST=127.0.0.1
REVERB_PORT=18080
REVERB_SCHEME=http
```

### Testes

Use uma cópia de desenvolvimento com dependências de teste. O PHPUnit usa SQLite em memória por padrão. **Não aponte os testes para um banco com dados reais.** O teste de navegador cria contas fictícias. Inicie a aplicação na porta 9019 em outro terminal ou defina FECHO_URL.

```bash
composer test
python3 -m venv .venv
source .venv/bin/activate
python -m pip install playwright
python -m playwright install chromium
python tests/fluxo.py
python tests/mercado.py
```

## Limites da demonstração

Os pagamentos são simulados. O contrato é um registro do aceite, sem verificação de identidade ou assinatura digital. Quem possuir um link ativo de orçamento do módulo legado pode responder por ele. Não exponha a instalação de demonstração à internet. Para produção, revise HTTPS, autenticação, moderação de arquivos, cópias de segurança e tratamento de dados pessoais.
