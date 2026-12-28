@extends('base')
@section('titulo','Editar perfil')
@section('conteudo')
<header><h1>Editar perfil<span>.</span></h1><a class="link" href="/perfis/{{ $eu->id }}">Ver perfil público <x-icon name="diagonal" size="14"/></a></header>
<form method="post" class="folha campos editor" enctype="multipart/form-data">@csrf
<label>Nome público<input name="name" maxlength="60" required value="{{ old('name',$eu->name) }}"></label>
<label>Foto ou logotipo · PNG, JPEG ou WebP até 1,8 MB<input type="file" name="foto" accept=".png,.jpeg,.jpg,.webp"></label>
<label>{{ $eu->empresa()?'Área de atuação':'Habilidades' }}<input name="habilidades" maxlength="180" value="{{ old('habilidades',$eu->habilidades) }}"></label>
<label>Sobre<textarea name="bio" rows="5" maxlength="1000">{{ old('bio',$eu->bio) }}</textarea></label>
<label>Site ou portfólio<input type="url" name="portfolio" maxlength="500" value="{{ old('portfolio',$eu->portfolio) }}" placeholder="https://"></label>
<button class="btn">Salvar perfil</button>
</form>
@endsection
