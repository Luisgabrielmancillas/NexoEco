@extends('layouts.admin-panel')
@section('admin-content')
<div class="message-admin {{ $kind === 'notice' ? 'message-admin-notices' : '' }}">
<a class="message-back" href="{{ route('admin.site-messages.index', $kind) }}">← Volver a {{ $kind === 'notice' ? 'avisos' : 'anuncios' }}</a>
<header class="message-heading"><div class="message-heading-copy"><span class="message-eyebrow">Comunicación de NexoEco</span><h1>{{ $message->exists ? 'Editar' : 'Crear' }} {{ $kind === 'notice' ? 'aviso' : 'anuncio' }}</h1><p>Prepara tu mensaje, elige cuándo compartirlo y revisa cómo se verá antes de publicar.</p></div><span class="message-editor-label"><x-seller-icon name="edit"/>{{ $message->exists ? 'Editando publicación' : 'Nueva publicación' }}</span></header>
<div class="message-editor-layout">
<form class="site-message-form message-editor-form" method="POST" enctype="multipart/form-data" action="{{ $message->exists ? route('admin.site-messages.update', [$kind, $message]) : route('admin.site-messages.store', $kind) }}" data-message-preview>
@csrf @if($message->exists) @method('PUT') @endif
<section class="message-form-section"><div class="message-section-heading"><span>01</span><div><h2>El contenido de tu mensaje</h2><p>Un título claro y un mensaje que se entienda a primera vista.</p></div></div>
<label>Título<input name="title" maxlength="180" required value="{{ old('title', $message->title) }}"></label>
<label>Mensaje<textarea name="body" rows="5" maxlength="5000" required>{{ old('body', $message->body) }}</textarea></label>
<label>Estado<select name="enabled"><option value="1" @selected(old('enabled', $message->enabled) == 1)>Activo</option><option value="0" @selected(old('enabled', $message->enabled) == 0)>Desactivado</option></select></label>
<label>Destinatarios<select name="audience">@foreach(['all' => 'Todos', 'buyers' => 'Compradores', 'sellers' => 'Vendedores'] + ($kind === 'announcement' ? ['guests' => 'Visitantes sin sesión'] : []) as $value => $label)<option value="{{ $value }}" @selected(old('audience', $message->audience) === $value)>{{ $label }}</option>@endforeach</select></label>
</section>
@if($kind === 'announcement')
<section class="message-form-section"><div class="message-section-heading"><span>02</span><div><h2>Imagen y enlaces</h2><p>Dale identidad a tu anuncio y un siguiente paso a tus visitantes.</p></div></div>
<label>Imagen (JPG, PNG o WebP; máximo 5 MB)<input type="file" name="image" accept="image/jpeg,image/png,image/webp"></label>
@if($message->image)<img class="site-preview-image" src="{{ Storage::disk('public')->url($message->image) }}" alt="Imagen actual"><label><input type="checkbox" name="remove_image" value="1"> Quitar imagen actual</label>@endif
<fieldset><legend>Botones opcionales</legend><p>Destinos internos, por ejemplo /comprador/dashboard#productos, /vender o #tiendas.</p>
@for($i = 0; $i < 3; $i++)
<label>Texto del botón {{ $i + 1 }}<input name="buttons[{{ $i }}][label]" maxlength="60" value="{{ old("buttons.$i.label", $message->buttons[$i]['label'] ?? '') }}"></label>
<label>Destino del botón {{ $i + 1 }}<input name="buttons[{{ $i }}][url]" maxlength="500" value="{{ old("buttons.$i.url", $message->buttons[$i]['url'] ?? '') }}"></label>
@endfor</fieldset>
</section>
@endif
<section class="message-form-section"><div class="message-section-heading"><span>{{ $kind === 'notice' ? '02' : '03' }}</span><div><h2>Programación</h2><p>Fechas y horas de Ciudad de México. Deja las fechas vacías para publicar desde ahora y sin vencimiento.</p></div></div><fieldset><legend class="message-fieldset-label">Periodo de publicación</legend>
@foreach(['starts_at' => 'Inicio', 'ends_at' => 'Fin'] as $field => $label)
<label>{{ $label }}<input type="datetime-local" name="{{ $field }}" value="{{ old($field, $message->$field?->timezone('America/Mexico_City')->format('Y-m-d\TH:i')) }}"></label>
@endforeach
<div class="message-fieldset-label">Días de la semana <small>Sin selección: todos los días</small></div><div class="site-weekdays">@foreach([1 => 'Lunes', 2 => 'Martes', 3 => 'Miércoles', 4 => 'Jueves', 5 => 'Viernes', 6 => 'Sábado', 7 => 'Domingo'] as $day => $label)<label><input type="checkbox" name="weekdays[]" value="{{ $day }}" @checked(in_array($day, old('weekdays', $message->weekdays ?? [])))> {{ $label }}</label>@endforeach</div>
<label>Hora diaria de inicio<input type="time" name="daily_start" value="{{ old('daily_start', substr($message->daily_start ?? '', 0, 5)) }}"></label>
<label>Hora diaria de fin<input type="time" name="daily_end" value="{{ old('daily_end', substr($message->daily_end ?? '', 0, 5)) }}"></label><p>El fin diario debe ser posterior al inicio dentro del mismo día.</p>
</fieldset></section>
<fieldset class="message-form-section" @if($kind === 'notice') hidden @endif><legend>Frecuencia del anuncio</legend>
<label>Mostrar<select name="frequency">@foreach(['entry' => 'Una vez en cada entrada a la página', 'session' => 'Una vez por sesión de la pestaña', 'once' => 'Una sola vez por persona', 'limited' => 'Un número máximo de veces por persona', 'repeat' => 'Repetir con intervalo'] as $value => $label)<option value="{{ $value }}" @selected(old('frequency', $message->frequency) === $value)>{{ $label }}</option>@endforeach</select></label>
<label>Máximo de apariciones por persona<input type="number" name="max_views" min="1" max="1000" required value="{{ old('max_views', $message->max_views) }}"></label>
<label>Esperar al entrar (segundos)<input type="number" name="delay_seconds" min="0" max="3600" required value="{{ old('delay_seconds', $message->delay_seconds) }}"></label>
<label>Intervalo entre repeticiones (segundos)<input type="number" name="interval_seconds" min="10" max="604800" required value="{{ old('interval_seconds', $message->interval_seconds) }}"></label>
<p>Los límites se guardan por cuenta. Para visitantes sin sesión se usa su sesión del navegador.</p></fieldset>
<div class="message-form-actions"><button class="message-button primary" type="submit"><x-seller-icon name="check"/>Guardar y aplicar</button><a class="message-button secondary" href="{{ route('admin.site-messages.index', $kind) }}">Cancelar</a></div>
</form>
<aside class="message-preview-panel"><div class="message-preview-heading"><h2>Vista previa en vivo</h2><span class="message-live"><i></i>En vivo</span></div><p>Así se verá tu {{ $kind === 'notice' ? 'aviso en la parte superior del dashboard' : 'anuncio al abrirse en la página' }}.</p><div class="message-preview-stage"><div class="message-browser-chrome"><i></i><i></i><i></i><span>nexoeco</span></div><div class="message-preview-canvas {{ $kind === 'notice' ? 'is-notice' : '' }}"><div data-preview-output class="{{ $kind === 'notice' ? 'site-notices' : 'site-preview' }}"><img data-preview-image class="site-preview-image" alt="" hidden><h3 data-preview-title></h3><p data-preview-body></p><div data-preview-buttons class="site-message-buttons"></div></div>@if($kind === 'notice')<div class="message-preview-skeleton" aria-hidden="true"><span></span><span></span><span></span></div>@endif</div></div><div class="message-preview-note"><x-seller-icon name="shield"/><p>Solo compradores, vendedores y los visitantes seleccionados ven tus publicaciones. Administradores y moderadores quedan excluidos.</p></div></aside>
</div></div>
@endsection
