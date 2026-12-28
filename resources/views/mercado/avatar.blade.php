@if($pessoa->foto)
<img class="avatar" src="/fotos/{{ $pessoa->id }}" alt="">
@else
<span class="avatar" data-cor="{{ $pessoa->id % 6 }}">{{ mb_strtoupper(mb_substr($pessoa->name,0,1)) }}</span>
@endif
