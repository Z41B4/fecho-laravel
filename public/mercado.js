document.addEventListener('click', event => {
    const button = event.target.closest('[data-confirmar]');
    if (button && !window.confirm(button.dataset.confirmar)) event.preventDefault();
    document.querySelectorAll('.menu[open]').forEach(menu => {
        if (!menu.contains(event.target)) menu.open = false;
    });
});

const sala = document.querySelector('[data-chat]');
if (sala) {
    const lista = sala.querySelector('.historico');
    const formChat = sala.querySelector('.escrever');
    const token = document.querySelector('meta[name="csrf-token"]').content;
    const headers = {'Accept': 'application/json', 'X-CSRF-TOKEN': token};
    lista.scrollTop = lista.scrollHeight;
    let lendo = false;
    async function ler() {
        if (lendo || document.hidden) return;
        lendo = true;
        try {
            const desde = lista.lastElementChild?.dataset.registro || '0';
            const res = await fetch('/mesa/' + sala.dataset.chat + '/historico?desde=' + desde, {headers});
            if (!res.ok) return;
            const dados = await res.json();
            if (dados.html.trim()) {
                lista.insertAdjacentHTML('beforeend', dados.html);
                lista.scrollTop = lista.scrollHeight;
            }
            if (Number(sala.dataset.versao) !== dados.versao) {
                sala.querySelector('[data-atualizar]').hidden = false;
                document.querySelectorAll('.ferramentas-mesa form:not(.relato form) button').forEach(b => b.disabled = true);
            }
        } catch { /* Tenta novamente no próximo intervalo. */ }
        finally { lendo = false; }
    }
    formChat?.addEventListener('submit', async event => {
        event.preventDefault();
        const botao = formChat.querySelector('button');
        botao.disabled = true;
        try {
            const res = await fetch(formChat.action, {method:'POST', body:new FormData(formChat), headers});
            if (!res.ok) throw new Error();
            formChat.reset();
            await ler();
        } catch {
            window.alert('Não foi possível enviar. Confira a conexão e atualize a página.');
        } finally { botao.disabled = false; }
    });
    document.addEventListener('visibilitychange', ler);
    let conectado = false;
    setInterval(() => { if (!conectado) ler(); }, 4000);
    setInterval(() => { if (conectado) ler(); }, 30000);
    // Reverb é opcional. O canal só sinaliza mudanças, o histórico continua protegido pela policy.
    if (sala.dataset.chave) {
        const proto = location.protocol === 'https:' ? 'wss://' : 'ws://';
        const socket = new WebSocket(proto + location.hostname + ':' + sala.dataset.porta +
            '/app/' + encodeURIComponent(sala.dataset.chave) + '?protocol=7&client=js&version=8.4.0');
        const channel = 'private-negocio.' + sala.dataset.chat;
        socket.onclose = () => { conectado = false; };
        socket.onmessage = async e => {
            const msg = JSON.parse(e.data);
            if (msg.event === 'pusher:connection_established') {
                const body = new URLSearchParams({channel_name:channel, socket_id:JSON.parse(msg.data).socket_id});
                const res = await fetch('/broadcasting/auth', {method:'POST',headers,body});
                if (res.ok) socket.send(JSON.stringify({event:'pusher:subscribe',data:{channel,...await res.json()}}));
            }
            if (msg.event === 'pusher_internal:subscription_succeeded') { conectado = true; ler(); }
            if (msg.event === 'pusher:ping') socket.send(JSON.stringify({event:'pusher:pong',data:{}}));
            if (msg.event === 'mudou') ler();
        };
    }
}
