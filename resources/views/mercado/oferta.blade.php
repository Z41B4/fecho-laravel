@if($direta)
<form method="post" action="{{ $destino }}">
    @csrf
    <input type="hidden" name="versao" value="{{ $versao }}">
    <button class="btn" name="acao" value="contratar" data-confirmar="Confirmar a contratação pelo preço e prazo publicados?">Contratar serviço <x-icon name="arrow" size="17"/></button>
</form>
@endif
<details @if(!$anuncio->servico() && !$versao || $errors->any()) open @endif>
    <summary class="btn claro">{{ $contra?'Fazer contraproposta':'Enviar proposta' }}</summary>
    <form class="campos" method="post" action="{{ $destino }}">@csrf
        <input type="hidden" name="versao" value="{{ $versao }}">
        <div class="dupla">
        <label>Valor (R$)<input required name="valor" inputmode="decimal" maxlength="10" value="{{ old('valor',number_format($valor/100,2,',','')) }}"></label>
        <label>Dias<input required name="dias" type="number" min="1" max="365" value="{{ old('dias',$dias) }}"></label>
        </div>
        @unless($anuncio->servico())<small>Limite de {{ $anuncio->preco() }}</small>@endunless
        <label>Condições opcionais<textarea name="texto" maxlength="2000" rows="3" placeholder="Como pretende fazer a entrega?">{{ old('texto') }}</textarea></label>
        <button class="btn" name="acao" value="ofertar">{{ $contra?'Enviar contraproposta':'Confirmar proposta' }}</button>
    </form>
</details>
