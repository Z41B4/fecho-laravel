# Fecho · Propostas comerciais

[![Testes](https://github.com/Z41B4/fecho-laravel/actions/workflows/testes.yml/badge.svg)](https://github.com/Z41B4/fecho-laravel/actions)

[Login](docs/login.png) · [Propostas em lista](docs/lista.png) · [Clientes](docs/clientes.png) · [Editor](docs/editor.png) · [Visão do cliente](docs/cliente.png) · [Painel no celular](docs/celular.png)

Fecho é um projeto de estudo em **Laravel 13, PHP, Blade e SQLite**. Um freelancer monta um orçamento com vários serviços, compartilha um link e acompanha a resposta do cliente. O cliente pode aprovar ou recusar sem precisar abrir uma conta.

![Painel com valores aprovados, propostas em aberto e distribuição por situação](docs/painel.png)

No painel, clique em uma situação na legenda do gráfico para filtrar as propostas. Os botões ao lado de **Propostas recentes** alternam entre pastas coloridas por cliente e uma lista compacta. O navegador lembra a última escolha.

## Rodar localmente

Use PHP 8.4.1 ou superior em ambiente de 64 bits, Composer 2 e as extensões PDO SQLite, mbstring, DOM e XML. O CSS e o JavaScript ficam em `public/`, sem etapa de compilação. As fontes [DM Sans](public/fonts/dmsans-OFL.txt) e [Newsreader](public/fonts/newsreader-OFL.txt) são servidas localmente.

```bash
git clone https://github.com/Z41B4/fecho-laravel.git
cd fecho-laravel
composer install
composer setup
php artisan serve --port=9050
```

Abra [localhost:9050](http://127.0.0.1:9050) e clique em **Criar conta**. O comando `composer setup` cria o arquivo de ambiente e o banco se faltarem, gera a chave se estiver vazia e executa as migrações.

## Demonstração em dois navegadores

1. Entre com uma conta nova e escolha **Carregar exemplos**. O painel recebe 6 clientes e 12 propostas fictícias. Essa opção só aparece em contas sem clientes.
2. Em **Clientes**, cadastre um contato fictício e clique em **Salvar e criar proposta**.
3. Adicione os serviços e as quantidades. Para representar R$ 1.250,90, digite `1250,90`. O desconto é um valor fixo em reais.
4. Salve o rascunho, revise os valores e clique em **Gerar link**. Copie a URL para uma janela anônima no mesmo computador.
5. Registre uma resposta e um comentário. Atualize o painel do freelancer e confira o novo estado da proposta.
6. Selecione **Imprimir / PDF** e use a opção de salvar em PDF do navegador. A folha de impressão oculta os controles do painel.

![Proposta com condições, detalhamento de valores e formulário de resposta](docs/cliente.png)

## Regras da aplicação

| Situação | Comportamento |
|---|---|
| Rascunho | Somente o responsável pode abrir e editar. |
| Aguardando | O link está ativo. Para editar, o responsável precisa cancelá-lo e voltar ao rascunho. |
| Aprovada | A primeira aprovação registra data e comentário e inclui o valor no total aprovado. |
| Recusada | A decisão é preservada e o valor fica fora dos totais financeiros. |
| Expirada | A data de validade passou. A proposta fica disponível para leitura até a revogação do link. |

- **Valores monetários** — [Orcamento](app/Services/Orcamento.php) converte preços em centavos e recalcula cada item no servidor. A prévia em JavaScript não determina o valor gravado.
- **Separação de contas** — [User](app/Models/User.php) usa relacionamentos Eloquent para consultar apenas os clientes e as propostas daquela conta.
- **Resposta única** — [RespostaController](app/Http/Controllers/RespostaController.php) confere token, situação e validade na própria atualização SQL. Se duas abas responderem, a primeira alteração vence e a outra recebe HTTP 409.
- **Validade** — a proposta aceita respostas durante todo o último dia no fuso de São Paulo. A expiração é calculada na consulta, sem tarefa agendada.

## Testes

```bash
composer test
```

O PHPUnit executa os testes de funcionalidade com SQLite em memória. O [GitHub Actions](.github/workflows/testes.yml) também usa Playwright para testar o fluxo no Chrome com duas sessões independentes, conferir a impressão e verificar a largura das páginas em telas a partir de 320 pixels. Python só é necessário para esse teste opcional.

Para rodá-lo em outro terminal com o servidor local ativo, use uma base de demonstração. O teste cria uma conta e registros fictícios.

```bash
python3 -m venv .venv
source .venv/bin/activate
python -m pip install playwright
python -m playwright install chromium
python tests/fluxo.py
```

## Limites de uso

A aplicação foi preparada para demonstração local. A URL gerada em localhost só funciona no próprio computador. O envio do link é manual. Quem possuir o link ativo poderá consultar e responder à proposta. A resposta não verifica a identidade do destinatário e não constitui assinatura digital. Antes de usar com clientes reais, configure hospedagem com HTTPS, proteja os links nos logs e defina como verificar a identidade de cada cliente.
