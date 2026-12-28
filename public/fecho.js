document.querySelectorAll('.imprimir').forEach(btn => btn.onclick = () => window.print());
const copiar = document.getElementById('copiar');
if (copiar) {
    copiar.onclick = async () => {
        const url = document.getElementById('url');
        try {
            await navigator.clipboard.writeText(url.value);
            copiar.textContent = 'Copiado!';
        } catch {
            url.select();
            copiar.textContent = 'Use Ctrl+C';
        }
    };
}

const form = document.getElementById('orcamento');
if (form) {
    const linhas = document.getElementById('linhas');
    const adicionar = document.getElementById('adicionar');
    const moeda = new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' });

    function centavos(valor) {
        const [reais, fracao = ''] = valor.trim().split(/[,.]/);
        return Number(reais) * 100 + Number(fracao.padEnd(2, '0'));
    }

    function recalcular() {
        let soma = 0;
        Array.from(linhas.children).forEach((linha, indice) => {
            linha.querySelectorAll('input').forEach(input => {
                input.name = 'itens[' + indice + '][' + input.dataset.campo + ']';
            });
            const preco = linha.querySelector('[data-campo=preco]');
            const qtd = linha.querySelector('[data-campo=quantidade]');
            soma += centavos(preco.value) * Number(qtd.value);
            linha.querySelector('button').disabled = linhas.children.length === 1;
        });
        adicionar.disabled = linhas.children.length >= 25;
        soma -= centavos(document.getElementById('desconto').value);
        document.getElementById('total').value = Number.isSafeInteger(soma) && soma >= 0
            ? moeda.format(soma / 100) : 'Revise os valores';
    }

    adicionar.onclick = () => {
        const linha = linhas.firstElementChild.cloneNode(true);
        linha.querySelectorAll('input').forEach(input => {
            input.value = input.dataset.campo === 'quantidade' ? '1' : '';
        });
        linhas.append(linha);
        recalcular();
        linha.querySelector('input').focus();
    };
    linhas.onclick = event => {
        const botao = event.target.closest('.remover');
        if (botao && linhas.children.length > 1) {
            botao.closest('.item').remove();
            recalcular();
        }
    };
    form.addEventListener('input', recalcular);
    recalcular();
}

const seletor = document.querySelector('.alternar');
const colecao = document.querySelector('.colecao');
if (seletor && colecao?.childElementCount) {
    const botoes = seletor.querySelectorAll('button');
    function exibir(modo) {
        colecao.dataset.modo = modo;
        botoes.forEach(botao => botao.setAttribute('aria-pressed', String(botao.dataset.modo === modo)));
    }
    try {
        if (localStorage.getItem('fecho.visualizacao') === 'lista') exibir('lista');
    } catch { /* A visualização também funciona sem armazenamento. */ }
    botoes.forEach(botao => botao.addEventListener('click', () => {
        exibir(botao.dataset.modo);
        try { localStorage.setItem('fecho.visualizacao', botao.dataset.modo); } catch { /* Sessão privada. */ }
    }));
    seletor.hidden = false;
}
