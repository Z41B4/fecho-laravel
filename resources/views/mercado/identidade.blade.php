<div class="identidade">
    @include('mercado.avatar')
    <b>{{ $pessoa->name }}</b>
    @if($pessoa->avaliacoes_count)
        <span class="nota">★ {{ number_format($pessoa->avaliacoes_avg_nota,1,',','') }} ({{ $pessoa->avaliacoes_count }})</span>
    @endif
</div>
