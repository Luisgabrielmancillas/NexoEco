@extends('layouts.base')
@section('title', 'No se pudo completar la solicitud | NexoEco')
@section('content')
<main class="nexo-container seller-page"><section class="seller-card"><h1>No se pudo completar la solicitud</h1><p>Ocurrió un error. Inténtelo de nuevo más tarde.</p><a class="buyer-button" href="{{ url('/') }}">Volver al inicio</a></section></main>
@endsection
