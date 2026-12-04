@extends('papelia.base')
@section('titulo','Contacto')
@section('contenido')
<section class="contact-hero"><span class="contact-kicker">ESTAMOS PARA SERVIRTE</span><h1>Contáctanos</h1><p>Consulta precios, horarios y disponibilidad directamente en el establecimiento. Encuentra nuestros canales de comunicación en un solo lugar.</p></section>
<section class="contact-social"><h2>Conecta con nosotros</h2><p>Descubre novedades, productos y promociones en nuestras redes.</p>@include('papelia.redes', ['compacto'=>false])<p class="social-note">Los nombres de usuario y números son ejemplos para la presentación académica; todavía no corresponden a cuentas verificadas.</p></section><h2>Visítanos</h2>
<div class="secciones">
@forelse($sucursales as $s)
<section class="panel"><h2>{{ $s->papeleria }}</h2><h3>{{ $s->nombre }}</h3><p>{{ $s->direccion ?: 'Santo Domingo, República Dominicana' }}</p><p><strong>Teléfono:</strong> {{ trim($s->telefono ?? '') ?: (trim($s->telefono_papeleria ?? '') ?: '000-000-0000') }}</p><p><strong>Correo:</strong> {{ (!empty($s->correo) && !str_ends_with($s->correo, '.test')) ? $s->correo : 'ejemplo@gmail.com' }}</p><small>Los datos ficticios son exclusivamente ilustrativos.</small></section>
@empty
<section class="panel"><h2>Papelia</h2><p><strong>Teléfono:</strong> 000-000-0000</p><p><strong>Correo:</strong> ejemplo@gmail.com</p><small>Datos de demostración.</small></section>
@endforelse
</div>@endsection
