@extends('ui.layout-admin')
@section('main')
<h1>Bienvenido, {{ auth()->user()->nombre }}</h1><p class="muted">Selecciona un módulo del menú para consultar la información disponible.</p><div class="panel"><h2>IntegraPapel</h2><p>El escritorio registra las operaciones y la web consulta los datos recibidos. La sincronización automática aún no está implementada.</p></div>
@endsection
