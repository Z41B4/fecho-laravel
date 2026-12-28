<details class="relato"><summary>{{ isset($negocio)?'Pedir mediação':'Denunciar anúncio' }}</summary>
<form method="post" action="/anuncios/{{ $anuncio->id }}/chamados" class="campos">@csrf
@if(isset($negocio))<input type="hidden" name="negocio_id" value="{{ $negocio->id }}">@endif
<label>Descreva o problema<textarea name="motivo" required maxlength="1000"></textarea></label>
<button class="btn claro">Enviar à administração</button>
</form></details>
