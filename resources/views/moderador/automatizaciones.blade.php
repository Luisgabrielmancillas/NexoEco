@extends('layouts.moderator-panel')
@section('moderator-content')
<section class="mod-card"><h2>Mensajes automáticos de vendedores</h2><p>Revise los mensajes de bienvenida y de ausencia. Los mensajes desactivados por moderación no pueden ser reactivados por el vendedor.</p>
@forelse($automations as $automation)
<article class="mod-card"><h3>{{ $automation->user?->name ?? 'Cuenta eliminada' }} · {{ $automation->kind === 'welcome' ? 'Bienvenida' : 'Fuera de horario' }}</h3><p>{{ $automation->moderation_blocked ? 'Desactivado por moderación' : ($automation->enabled ? 'Activo' : 'Desactivado') }}</p><p class="growth-preline">{{ $automation->body }}</p>
<form method="POST" action="{{ route('moderador.automatizaciones.moderar', $automation) }}">@csrf<label for="reason-{{ $automation->id }}">Motivo de moderación</label><textarea id="reason-{{ $automation->id }}" name="motivo" required minlength="10" maxlength="2000"></textarea><button class="mod-button secondary" name="accion" value="desactivar">Desactivar</button><button class="mod-button danger" name="accion" value="eliminar">Eliminar</button></form></article>
@empty<p>No hay mensajes automáticos registrados.</p>@endforelse
{{ $automations->links() }}</section>
@endsection
