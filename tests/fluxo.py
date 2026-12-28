"""Execute contra uma instalação local de testes. Cria um usuário com dados fictícios."""

import os
import secrets
from playwright.sync_api import sync_playwright, expect

url = os.getenv("FECHO_URL", "http://127.0.0.1:9050")


def foto(page, nome):
    assert page.evaluate("document.documentElement.scrollWidth <= innerWidth"), nome
    if os.getenv("CAPTURAR"):
        page.screenshot(path="docs/" + nome + ".png", full_page=True)


def fluxo(browser):
    page = browser.new_page(viewport={"width": 1400, "height": 940}, locale="pt-BR")
    page.set_default_timeout(4000)
    page.goto(url + "/cadastro")
    senha = secrets.token_hex(12)
    page.get_by_label("Seu nome ou empresa").fill("Studio Lima")
    page.get_by_label("E-mail").fill(secrets.token_hex(8) + "@example.com")
    page.get_by_label("Senha", exact=True).fill(senha)
    page.get_by_label("Confirmar senha").fill(senha)
    page.get_by_text("Criar minha conta").click()
    page.get_by_text("Carregar exemplos").click()
    expect(page.locator(".registro")).to_have_count(6)
    page.goto(url)
    foto(page, "painel")
    for largura in [1024, 800, 390, 360]:
        page.set_viewport_size({"width": largura, "height": 820})
        assert page.evaluate("document.documentElement.scrollWidth <= innerWidth"), (
            largura
        )
        if largura == 390:
            foto(page, "celular")
    page.set_viewport_size({"width": 1400, "height": 940})
    page.get_by_text("Ver todas").click()
    page.get_by_label("Buscar proposta").fill("Identidade")
    page.get_by_text("Buscar", exact=True).click()
    expect(page.locator(".registro")).to_have_count(1)
    page.get_by_text("Clientes", exact=True).click()
    page.get_by_label("Nome ou empresa").fill("Oficina Aurora")
    page.get_by_label("E-mail").fill("oficina@example.com")
    page.get_by_text("Salvar e criar proposta").click()
    page.get_by_label("Título do projeto").fill("Redesign de site")
    page.get_by_label("Descrição").fill("Interfaces do site")
    page.get_by_label("Qtd.").fill("3")
    page.get_by_label("Preço unitário (R$)").fill("950,50")
    page.get_by_text("Adicionar serviço").click()
    page.get_by_label("Descrição").last.fill("Implementação em Laravel")
    page.get_by_label("Preço unitário (R$)").last.fill("3200")
    page.get_by_label("Desconto (R$)").fill("51,50")
    page.get_by_label("Condições e observações").fill(
        "Entrega em 20 dias úteis após a aprovação. Inclui duas rodadas de ajustes."
    )
    page.get_by_role("heading", name="Serviços").click()
    expect(page.locator("output")).to_contain_text("6.000,00")
    foto(page, "editor")
    page.get_by_text("Salvar rascunho").click()
    expect(page.locator(".total")).to_contain_text("6.000,00")
    page.get_by_text("Gerar link").click()
    link = page.get_by_label("Link da proposta").input_value()
    cliente = browser.new_page(viewport={"width": 1100, "height": 1030})
    cliente.goto(link)
    expect(cliente.locator(".tag")).to_have_text("Aguardando")
    foto(cliente, "cliente")
    cliente.set_viewport_size({"width": 390, "height": 844})
    assert cliente.evaluate("document.documentElement.scrollWidth <= innerWidth")
    cliente.get_by_label("Comentário opcional").fill("Podemos começar na segunda!")
    cliente.get_by_text("Aprovar proposta").click()
    expect(cliente.locator(".tag")).to_have_text("Aprovada")
    page.reload()
    expect(page.locator(".resposta")).to_contain_text("Podemos começar")
    page.get_by_text("Visão geral").click()
    expect(page.locator(".hero strong")).to_contain_text("20.450,00")
    print(
        "OK - cadastro, painel, busca, cálculos, link externo e aprovação em outra sessão."
    )


if __name__ == "__main__":
    with sync_playwright() as pw:
        browser = pw.chromium.launch(executable_path=os.getenv("CHROME_BIN"))
        fluxo(browser)
        browser.close()
