@if($lista->hasPages())
<div class="paginacao">
@if($lista->previousPageUrl())<a class="link" href="{{ $lista->previousPageUrl() }}">Anterior</a>@endif
<span>{{ $lista->currentPage() }} de {{ $lista->lastPage() }}</span>
@if($lista->nextPageUrl())<a class="link" href="{{ $lista->nextPageUrl() }}">Próxima</a>@endif
</div>
@endif
