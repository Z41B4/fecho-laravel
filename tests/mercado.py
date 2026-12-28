"""Duas sessões com dados fictícios. Use apenas uma instalação de teste."""

import os
import secrets
from playwright.sync_api import sync_playwright, expect
from fluxo import responsivo, url


def clicar(p, nome):
    p.get_by_text(nome, exact=True).first.click()


def foto(p, nome):
    p.evaluate("document.fonts.ready")
    if os.getenv("CAPTURAR"):
        p.screenshot(path="docs/v2/" + nome + ".png", full_page=True)


def conta(browser, papel, nome):
    p = browser.new_page(
        base_url=url, viewport={"width": 1380, "height": 910}, locale="pt-BR"
    )
    p.set_default_timeout(6000)
    p.on("dialog", lambda d: d.accept())
    p.goto("/")
    responsivo(p)
    clicar(p, "Quero contratar" if papel == "empresa" else "Quero trabalhar")
    expect(p.locator("[name=papel]:checked")).to_have_value(papel)
    p.fill("[name=name]", nome)
    p.fill("[name=email]", secrets.token_hex(8) + "@example.com")
    senha = secrets.token_hex(10)
    p.fill("[name=password]", senha)
    p.fill("[name=password_confirmation]", senha)
    clicar(p, "Criar minha conta")
    expect(p.locator("h1")).to_contain_text(nome)
    responsivo(p)
    return p


def publicar(p, nome, acao):
    clicar(p, acao)
    p.fill("[name=titulo]", nome)
    p.select_option("[name=categoria_id]", "2")
    p.fill(
        "[name=descricao]",
        "Criação da API com integração ao painel, testes automatizados e documentação.",
    )
    p.fill("[name=valor]", "3500")
    responsivo(p)
    clicar(p, acao)
    expect(p.locator("h1")).to_have_text(nome)
    responsivo(p)
    return p.url


def enviar(p, texto):
    p.locator(".escrever textarea").fill(texto)
    p.get_by_role("button", name="Enviar mensagem").click()
    expect(p.locator(".historico")).to_contain_text(texto)


def testar(b):
    f = conta(b, "freelancer", "Henrique Zaiba")
    e = conta(b, "empresa", "Norte Studio")
    vaga = publicar(e, "Integração com API de entregas", "Publicar oportunidade")
    f.goto("/oportunidades")
    f.fill("[name=q]", "API de entregas")
    clicar(f, "Filtrar")
    f.locator("a.cartao").first.click()
    assert f.url == vaga
    f.fill("[name=valor]", "3200")
    f.fill("[name=texto]", "Incluo a documentação e duas rodadas de revisão.")
    clicar(f, "Confirmar proposta")
    expect(f.locator(".historico")).to_contain_text("R$ 3.200,00")
    sala = f.url
    e.goto("/avisos")
    e.locator("a.linha").first.click()
    assert e.url == sala
    clicar(e, "Fazer contraproposta")
    e.fill("[name=valor]", "3000")
    e.fill("[name=dias]", "12")
    e.locator("details [name=texto]").first.fill(
        "Consegue fechar por esse valor com mais dois dias de prazo?"
    )
    clicar(e, "Enviar contraproposta")
    expect(e.locator(".historico")).to_contain_text("R$ 3.000,00")
    f.reload()
    enviar(f, "Com esse prazo, consigo sim!")
    expect(e.locator(".historico")).to_contain_text("consigo sim!", timeout=9000)
    responsivo(f)
    foto(f, "negociacao")
    clicar(f, "Aceitar proposta")
    clicar(f, "Iniciar trabalho")
    f.get_by_label("Detalhes ou link").fill("Primeira entrega disponível para revisão.")
    f.locator("[name=arquivo]").set_input_files("docs/cliente.png")
    clicar(f, "Enviar entrega")
    expect(f.locator(".historico")).to_contain_text("Entrega enviada")
    e.reload()
    expect(e.locator('a[href^="/arquivos"]')).to_be_visible()
    clicar(e, "Pedir ajustes")
    e.get_by_label("O que precisa mudar?").fill("Incluir exemplo de retorno.")
    clicar(e, "Solicitar ajustes")
    expect(e.locator(".historico")).to_contain_text("Ajustes solicitados")
    f.reload()
    f.get_by_label("Detalhes ou link").fill("Exemplo incluído.")
    clicar(f, "Enviar entrega")
    expect(f.locator(".evento").last).to_contain_text("Exemplo incluído.")
    e.reload()
    clicar(e, "Aprovar entrega")
    e.get_by_label("Sua avaliação pública").fill(
        "Ótima comunicação e entrega no prazo!"
    )
    clicar(e, "Publicar avaliação")
    expect(e.locator("body")).to_contain_text("Avaliação registrada")
    e.locator('a[href^="/contratos/"]').click()
    responsivo(e)
    foto(e, "contrato")
    e.goto("/")
    expect(e.locator("#financeiro")).to_contain_text("R$ 3.000,00")
    f.goto("/")
    servico = publicar(f, "API de gestão de pedidos", "Publicar serviço")
    e.goto(servico)
    clicar(e, "Contratar serviço")
    expect(e.locator(".historico")).to_contain_text("Contratação direta")
    e.goto("/")
    responsivo(e)
    foto(e, "empresa")
    f.goto("/")
    foto(f, "freelancer")
    f.set_viewport_size({"width": 390, "height": 850})
    foto(f, "celular")
    for path in [
        "/salvos",
        "/mensagens",
        "/contratos",
        "/perfil",
        "/profissionais",
        "/servicos",
        "/meus",
        "/avisos",
    ]:
        assert f.goto(path).ok, path
        responsivo(f)
    print(
        "OK - cadastro, anúncios, mensagens, contraproposta, contrato, entrega, revisão, avaliação e compra direta."
    )


if __name__ == "__main__":
    with sync_playwright() as pw:
        browser = pw.chromium.launch(executable_path=os.getenv("CHROME_BIN"))
        testar(browser)
        browser.close()
