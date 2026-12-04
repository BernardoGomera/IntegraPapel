@extends('ui.layout-admin')
@section('title','Sincronización · IntegraPapel')
@section('main')
<h1>Monitoreo de sincronización</h1>
<p class="muted">Recepciones confirmadas por la API · {{ $nombre }}</p>
<div class="cards">
    <div class="metric">Operaciones recibidas<strong>{{ number_format($resumen['total']) }}</strong></div>
    <div class="metric">Recibidas hoy<strong class="positive">{{ number_format($resumen['hoy']) }}</strong></div>
    <div class="metric">Identificadores mapeados<strong>{{ number_format($resumen['mapeos']) }}</strong></div>
    <div class="metric">Última recepción<strong style="font-size:16px">{{ $resumen['ultima'] ?? 'Sin recepciones' }}</strong></div>
</div>
<div class="panel">
<h2>Historial de recepciones</h2>
<p class="muted">Los reenvíos duplicados no crean otra recepción. La cola pendiente y los errores de conexión se conservan en el escritorio; esta pantalla no indica si está conectado actualmente.</p>
@if($errors->any())<p class="negative">{{ $errors->first() }}</p>@endif
<form class="filters" method="GET" action="{{ route('prototipo.sincronizacion') }}">
<label>Entidad<select name="entidad"><option value="">Todas</option>@foreach($entidades as $e)<option value="{{ $e }}" @selected(request('entidad')===$e)>{{ ucfirst(str_replace('_',' ',$e)) }}</option>@endforeach</select></label>
<label>Desde<input type="date" name="desde" value="{{ request('desde') }}"></label>
<label>Hasta<input type="date" name="hasta" value="{{ request('hasta') }}"></label>
<label>UUID de operación<input name="uuid" maxlength="36" value="{{ request('uuid') }}" placeholder="Identificador exacto"></label>
<button>Filtrar</button><a class="reset-filter" href="{{ route('prototipo.sincronizacion') }}">Limpiar</a>
</form>
<div class="scroll"><table><thead><tr><th>ID</th><th>Entidad</th><th>Operación UUID</th><th>Versión</th><th>Recepción</th><th>Estado</th></tr></thead><tbody>
@forelse($registros as $r)<tr><td>{{ $r->id_recepcion }}</td><td>{{ ucfirst(str_replace('_',' ',$r->entidad)) }}</td><td>{{ $r->id_operacion }}</td><td>{{ $r->version_origen }}</td><td>{{ $r->fecha_recepcion }}</td><td class="positive">Recibido</td></tr>
@empty<tr><td colspan="6">No hay operaciones para los filtros seleccionados.</td></tr>@endforelse
</tbody></table></div>
<div class="pagination-custom">@if($registros->previousPageUrl())<a href="{{ $registros->previousPageUrl() }}">← Anterior</a>@endif<span>Página {{ $registros->currentPage() }} de {{ $registros->lastPage() }} · {{ $registros->total() }} registros</span>@if($registros->nextPageUrl())<a href="{{ $registros->nextPageUrl() }}">Siguiente →</a>@endif</div>
</div>
@endsection
