@php
$fotos=json_decode(file_get_contents(public_path('papelia-fotos.json')),true);
$n=\Illuminate\Support\Str::ascii(mb_strtolower($a->nombre ?? ''));
$tipo=$a->tipo ?? '';
$key=$clave ?? null;
$grupo=false;
if (!$key) {
 if ($tipo==='SERVICIO') { $key='impresion'; $grupo=true; }
 elseif ($tipo==='COMBO') { $key=str_contains($n,'arte')?'arte':(str_contains($n,'escritura')?'escritura':(str_contains($n,'oficina')?'oficina':'escolar')); $grupo=true; }
 else {
 foreach (['grapadora'=>'grapadora','grapas'=>'grapas','lapiz'=>'lapiz','tijera'=>'tijera','borrador'=>'borrador','cuaderno'=>'cuaderno','marcador'=>'marcadores','block de dibujo'=>'libreta'] as $palabra=>$imagen) { if(str_contains($n,$palabra)){ $key=$imagen; break; } }
 if (!$key) { foreach (['boligrafo'=>'escritura','sacapuntas'=>'escritura','acuarela'=>'arte','pincel'=>'arte','crayon'=>'arte','regla'=>'escolar','cartuchera'=>'escolar','pegamento'=>'escolar','cinta'=>'oficina','perforadora'=>'oficina','clip'=>'oficina','resaltador'=>'oficina','corrector'=>'oficina','notas adhesivas'=>'oficina'] as $palabra=>$imagen) { if(str_contains($n,$palabra)){ $key=$imagen; $grupo=true; break; } } }
 }
}
$foto=$fotos[$key]??null;
@endphp
<figure class="foto">@if($foto)<img src="{{ $foto[3] }}" alt="{{ $grupo ? 'Referencia de categoría' : 'Fotografía referencial' }}: {{ $foto[0] }}" loading="lazy" referrerpolicy="no-referrer"><figcaption>{{ $grupo ? 'Referencia de categoría' : 'Foto referencial' }} · <a href="{{ $foto[4] }}" target="_blank" rel="noopener noreferrer">{{ $foto[1] }} / {{ $foto[2] }}</a></figcaption>@else<div class="sin-foto">Fotografía pendiente</div>@endif</figure>
