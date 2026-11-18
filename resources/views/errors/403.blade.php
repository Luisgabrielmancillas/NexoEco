@extends('layouts.base')
@section('title', 'Acceso no permitido | NexoEco')
@section('content')
<main class="nexo-container seller-page"><section class="seller-card"><h1>Acceso no permitido</h1><p>Su cuenta no tiene permiso para realizar esta acción.</p><a class="buyer-button" href="{{ url('/') }}">Volver al inicio</a></section></main>
@endsection
