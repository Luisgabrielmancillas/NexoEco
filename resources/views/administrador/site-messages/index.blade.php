@extends('layouts.admin-panel')
@section('admin-content')
<div class="message-admin {{ $kind === 'notice' ? 'message-admin-notices' : '' }}">
<header class="message-heading">
    <div class="message-heading-copy"><span class="message-eyebrow">Comunicación de NexoEco</span><h1>{{ $kind === 'notice' ? 'Avisos de la página' : 'Anuncios de la página' }}</h1>
    <p>{{ $kind === 'notice' ? 'Mantén a tu comunidad informada con mensajes breves en la parte superior de su dashboard.' : 'Comparte novedades y da visibilidad a lo que importa con anuncios que invitan a descubrir.' }}</p></div>
    <a class="message-button primary" href="{{ route('admin.site-messages.create', $kind) }}"><x-seller-icon name="plus"/>Crear {{ $kind === 'notice' ? 'aviso' : 'anuncio' }}</a>
</header>
<div class="message-context"><span class="message-context-icon"><x-seller-icon :name="$kind === 'notice' ? 'chat' : 'megaphone'"/></span><div><strong>{{ $kind === 'notice' ? 'Una franja roja, un mensaje claro' : 'Tu mensaje, en el momento indicado' }}</strong><p>{{ $kind === 'notice' ? 'Visible solo en el dashboard general de compradores y vendedores.' : 'Combina imágenes, texto y botones. Tú eliges el público y la frecuencia.' }}</p></div><span class="message-live"><i></i>Actualización automática</span></div>
<div class="message-list-heading"><h2>{{ $kind === 'notice' ? 'Tus avisos' : 'Tus anuncios' }}</h2><span>{{ $messages->total() }} {{ $messages->total() === 1 ? 'publicación' : 'publicaciones' }}</span></div>
<div class="message-list">
@forelse($messages as $message)
<article class="message-card">
    <div class="message-card-top"><span class="message-badge {{ !$message->enabled ? 'muted' : ($message->activeNow() ? 'visible' : 'scheduled') }}"><i></i>{{ !$message->enabled ? 'Desactivado' : ($message->activeNow() ? 'Visible ahora' : 'Fuera del horario programado') }}</span><span class="message-card-type">{{ $kind === 'notice' ? 'Aviso superior' : 'Anuncio modal' }}</span></div>
    <div class="message-card-content">@if($message->image)<img class="message-card-image" src="{{ Storage::disk('public')->url($message->image) }}" alt="">@else<span class="message-card-symbol"><x-seller-icon :name="$kind === 'notice' ? 'chat' : 'megaphone'"/></span>@endif<div><h3>{{ $message->title }}</h3><p>{{ Str::limit($message->body, 200) }}</p></div></div>
    <div class="message-card-details"><div><x-seller-icon name="calendar"/><span><small>Periodo de publicación</small>{{ $message->starts_at?->timezone('America/Mexico_City')->format('d/m/Y · H:i') ?? 'Desde ahora' }} <span class="message-period-separator">→</span> {{ $message->ends_at?->timezone('America/Mexico_City')->format('d/m/Y · H:i') ?? 'Sin vencimiento' }}</span></div><div><x-seller-icon name="users"/><span><small>Destinatarios</small>{{ ['all' => 'Todos', 'buyers' => 'Compradores', 'sellers' => 'Vendedores', 'guests' => 'Visitantes sin sesión'][$message->audience] ?? 'Todos' }}</span></div></div>
    <footer class="message-card-footer"><span>Editado {{ $message->updated_at->timezone('America/Mexico_City')->format('d/m/Y') }}</span><div class="message-card-actions"><a class="message-button secondary" href="{{ route('admin.site-messages.edit', [$kind, $message]) }}"><x-seller-icon name="edit"/>Editar</a>
    <form method="POST" action="{{ route('admin.site-messages.destroy', [$kind, $message]) }}" onsubmit="return confirm('¿Eliminar este contenido?')">@csrf @method('DELETE')<button class="message-button danger" type="submit"><x-seller-icon name="trash"/>Eliminar</button></form></div></footer>
</article>
@empty
<section class="message-empty"><span class="message-empty-icon"><x-seller-icon :name="$kind === 'notice' ? 'chat' : 'megaphone'"/></span><span class="message-eyebrow">Todo listo para comenzar</span><h2>{{ $kind === 'notice' ? 'Tu próximo aviso empieza aquí' : 'Dale espacio a tu primera novedad' }}</h2><p>{{ $kind === 'notice' ? 'Crea un aviso para comunicar horarios, novedades o información importante a tu comunidad.' : 'Crea un anuncio con personalidad, elige cuándo mostrarlo y conecta con tu comunidad.' }}</p><a class="message-button primary" href="{{ route('admin.site-messages.create', $kind) }}"><x-seller-icon name="plus"/>Crear {{ $kind === 'notice' ? 'mi primer aviso' : 'mi primer anuncio' }}</a><div class="message-empty-features"><span><x-seller-icon name="calendar"/>Fechas y horarios</span><span><x-seller-icon name="users"/>Público a tu elección</span><span><x-seller-icon name="check"/>Cambios en vivo</span></div></section>
@endforelse
</div>
{{ $messages->links() }}
</div>
@endsection
