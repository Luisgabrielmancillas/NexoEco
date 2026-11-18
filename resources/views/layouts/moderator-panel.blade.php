@extends('layouts.base')
@section('body-class', 'moderation-workspace')
@section('site-header')@endsection
@section('content')
@php
    $moderatorName = auth()->user()->nombre_completo ?: auth()->user()->name;
    $initials = collect(explode(' ', trim($moderatorName)))->filter()->take(2)->map(fn($word) => mb_substr($word, 0, 1))->implode('');
    $modLinks = [
        ['moderador.dashboard', 'Resumen', 'grid', null],
        ['moderador.publicaciones', 'Publicaciones', 'file', 'publicaciones'],
        ['moderador.reportes', 'Reportes', 'flag', 'reportes'],
        ['moderador.vendedores', 'Vendedores', 'users', 'vendedores'],
        ['moderador.opiniones', 'Opiniones y comentarios', 'comment', 'opiniones'],
        ['moderador.automatizaciones', 'Mensajes automáticos', 'comment', null],
        ['moderador.analiticas', 'Analíticas', 'chart', null],
        ['moderador.configuracion', 'Configuración', 'settings', null],
        ['moderador.ayuda', 'Centro de ayuda', 'help', null],
    ];
@endphp
<aside data-counters-url="{{ route('moderador.contadores') }}" class="mod-sidebar" data-mod-sidebar aria-label="Menú de moderación" id="moderator-sidebar">
    <a class="mod-brand" href="{{ route('moderador.dashboard') }}"><span class="mod-brand-symbol"><i></i><i></i><i></i></span>NexoEco</a><a class="skip-link" href="#moderator-main">Saltar al contenido</a>
    <button class="mod-sidebar-close" type="button" data-mod-close aria-label="Cerrar menú"><x-mod-icon name="close"/></button>
    <span class="mod-sidebar-label">Espacio de trabajo</span>
    <nav class="mod-main-nav" aria-label="Navegación del moderador">
    @foreach($modLinks as [$routeName, $label, $icon, $counter])
        <a href="{{ route($routeName) }}" class="{{ request()->routeIs($routeName) || ($routeName === 'moderador.vendedores' && request()->routeIs('moderador.solicitudes.*')) ? 'active' : '' }}" @if(request()->routeIs($routeName)) aria-current="page" @endif><x-mod-icon name="{{ $icon }}"/><span>{{ $label }}</span>@if($counter)<b data-mod-counter="{{ $counter }}" @if(!($counts[$counter] ?? 0)) hidden @endif>{{ $counts[$counter] ?? 0 }}</b>@endif</a>
    @endforeach
    </nav>
    <form action="{{ route('logout') }}" method="POST" class="mod-logout">@csrf<button type="submit"><x-mod-icon name="logout"/>Cerrar sesión</button></form>
</aside>
<button class="mod-backdrop" data-mod-close type="button" aria-label="Cerrar menú" tabindex="-1"></button>
<div class="mod-workspace">
    <a class="mod-mobile-brand" href="{{ route('moderador.dashboard') }}">NexoEco</a>
    <a class="skip-link mod-mobile-skip" href="#moderator-main">Saltar al contenido</a>
    <header class="mod-header"><button type="button" class="mod-menu-button" data-mod-menu aria-controls="moderator-sidebar" aria-expanded="false" aria-label="Abrir menú"><x-mod-icon name="menu"/></button><div class="mod-welcome"><span>Centro de moderación</span><h1>{{ request()->routeIs('moderador.dashboard') ? 'Bienvenido, '.explode(' ', trim($moderatorName))[0] : ($pageTitle ?? 'Moderación') }}</h1><p>{{ request()->routeIs('moderador.dashboard') ? 'Aquí tiene lo que requiere su atención hoy.' : 'Supervise el espacio de nuestra comunidad.' }}</p></div><div class="mod-header-actions"><form action="{{ route('moderador.publicaciones') }}" method="GET" class="mod-search"><x-mod-icon name="search"/><input type="search" name="q" maxlength="150" value="{{ request('q') }}" placeholder="Buscar publicación…" aria-label="Buscar publicación"><button type="submit" aria-label="Buscar"><kbd>↵</kbd></button></form><a class="mod-alert-button" href="{{ route('moderador.reportes') }}" aria-label="Reportes abiertos: {{ $counts['reportes'] ?? 0 }}"><x-mod-icon name="bell"/><b data-mod-counter="reportes" @if(!($counts['reportes'] ?? 0)) hidden @endif>{{ $counts['reportes'] ?? 0 }}</b></a><a class="mod-avatar" href="{{ route('moderador.configuracion') }}" aria-label="Mi cuenta">{{ mb_strtoupper($initials) }}</a></div></header>
    <main class="mod-page" id="moderator-main" tabindex="-1">
        @if(session('success'))<div class="mod-notice success" role="status">{{ session('success') }}</div>@endif
        @if($errors->any())<div class="mod-notice" role="alert">{{ $errors->first() }}</div>@endif
        @yield('moderator-content')
    </main>
</div>
<dialog class="mod-delete-dialog" data-mod-confirm-dialog aria-labelledby="mod-delete-title" aria-describedby="mod-delete-description">
    <div class="mod-delete-heading"><span class="mod-delete-icon"><x-mod-icon name="flag"/></span><button type="button" data-mod-confirm-cancel aria-label="Cerrar confirmación"><x-mod-icon name="close"/></button></div>
    <h2 id="mod-delete-title">¿Eliminar este contenido?</h2>
    <p id="mod-delete-description">Se retirará del mercado local y su autor recibirá una notificación con el motivo que escribiste.</p>
    <div class="mod-delete-summary"><strong data-mod-confirm-name></strong><span>Motivo de la eliminación</span><p data-mod-confirm-reason></p></div>
    <div class="mod-delete-actions"><button type="button" class="mod-button secondary" data-mod-confirm-cancel autofocus>Cancelar</button><button type="button" class="mod-button danger" data-mod-confirm-submit>Confirmar eliminación</button></div>
</dialog>
@endsection
  