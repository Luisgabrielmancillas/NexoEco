@extends('layouts.base')
@section('title', 'Demasiadas solicitudes | NexoEco')
@section('content')
<main class="nexo-container seller-page"><section class="seller-card"><h1>Demasiadas solicitudes</h1><p>Espere unos momentos antes de intentarlo de nuevo.</p><a class="buyer-button" href="{{ url('/') }}">Volver al inicio</a></section></main>
@endsection
