@foreach($registros as $e)
<div data-registro="{{ $e->id }}" class="evento {{ $e->user_id===$eu->id?'meu':'' }} {{ $e->acao==='Mensagem'?'fala':'marco' }}">
    <small>{{ $e->user_id===$eu->id?'Você':$e->autor->name }} · {{ $e->created_at->format('d/m · H:i') }}</small>
    @if($e->acao!=='Mensagem')<b>{{ $e->acao }}</b>@endif
    @if($e->valor)<div>@brl($e->valor) · {{ $e->dias }} dia(s)</div>@endif
    @if($e->texto)<div class="texto">{{ $e->texto }}</div>@endif
    @if($e->arquivo)<a class="link" href="/arquivos/{{ $e->id }}">Baixar entrega ↓</a>@endif
</div>
@endforeach
