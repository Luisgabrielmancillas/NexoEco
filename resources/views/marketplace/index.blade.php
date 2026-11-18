@extends('layouts.marketplace')
@section('title', 'NexoEco - Mercado local')
@section('content')
<main class="nexo-container market-discovery">
    @if($solicitudVendedor?->estado === \App\Models\SolicitudVendedor::ESTADO_EN_REVISION && ! auth()->user()->tieneTipo('vendedor'))
        <div class="buyer-notice" role="status"><h2>Su cuenta de vendedor está en revisión</h2>Recibimos sus datos y documentos. Mientras revisamos su solicitud, puede usar su cuenta como comprador. <a class="buyer-text-link" href="{{ route('vendedor.register') }}">Consultar mi solicitud</a></div>
    @endif
    @if($errors->any())<div class="buyer-notice" role="alert">{{ $errors->first() }}</div>@endif
    <section class="market-hero">
        <div class="hero-content"><span class="hero-tag">Mercado local</span><h1 class="hero-title">Productos de emprendedores cerca de usted</h1><p class="hero-description">Descubra productos locales, compara opciones y conecta directamente con emprendedores de su comunidad.</p><a href="#productos" class="hero-button">Ver productos <x-market-icon name="chevron"/></a></div>
        <div class="hero-decoration" aria-hidden="true"><x-market-icon name="store"/></div>
    </section>
    @include('marketplace.partials.nearby-stores')
    @if($tiendasRecomendadas->isNotEmpty())
    <section class="market-discovery-section" aria-labelledby="recommended-stores-title"><div class="buyer-section-heading"><div><span class="buyer-eyebrow">Negocios para descubrir</span><h2 id="recommended-stores-title">Tiendas recomendadas</h2><p>Espacios patrocinados por negocios de su comunidad.</p></div></div><div class="market-store-row">@foreach($tiendasRecomendadas as $tienda)@include('marketplace.partials.store-card', ['sponsored' => true])@endforeach</div></section>
    @endif
    @if($busqueda || $categoriaSeleccionada || $seccionSeleccionada)
        <div class="market-filter-summary"><span>Mostrando {{ $seccionSeleccionada ? \App\Support\MarketplaceDepartments::ALL[$seccionSeleccionada]['label'] : ($categoriaSeleccionada ? $categorias->firstWhere('id_categoria', $categoriaSeleccionada)?->nombre_categoria : 'todo el catálogo') }}@if($busqueda) · “{{ $busqueda }}”@endif</span><a href="{{ route($catalogRoute) }}">Limpiar filtros <x-market-icon name="close"/></a></div>
    @endif
    <section id="tiendas" aria-label="Tiendas del mercado local" class="market-discovery-section">
        <div class="buyer-section-heading"><div><span class="buyer-eyebrow">Conozca a su comunidad</span><h2>Tiendas locales</h2><p>Encuentre su próximo negocio favorito.</p></div></div>
        @if($tiendas->count())
            <x-store-carousel id="local-store-track" label="Tiendas locales" :view-all-url="route('comprador.tiendas', request()->only('q', 'categoria', 'seccion'))">@foreach($tiendas as $tienda)@include('marketplace.partials.store-card')@endforeach</x-store-carousel>
        @else
            <div class="market-small-empty"><x-market-icon name="store"/><p>{{ $busqueda || $categoriaSeleccionada || $seccionSeleccionada ? 'No encontramos tiendas con esos filtros.' : 'Todavía no hay tiendas publicadas.' }}</p></div>
        @endif
    </section>
    <section id="productos" aria-label="Productos del mercado local" class="market-discovery-section">
        <div class="buyer-section-heading"><div><span class="buyer-eyebrow">Descubra el catálogo</span><h2>Productos para usted</h2><p>Explore lo que ofrecen los negocios de su comunidad.</p></div></div>
        @if($productos->count())
            <div class="buyer-grid marketplace-products-grid">@foreach($productos as $producto)@include('marketplace.partials.product-card')@endforeach</div>
            @if($productos->hasPages())<div class="market-pagination">{{ $productos->links('marketplace.partials.store-pagination', ['entity' => 'productos']) }}</div>@endif
        @else
            <div class="buyer-empty"><h2>No encontramos productos</h2><p>Prueba otra categoría o busca algo diferente.</p><a href="{{ route($catalogRoute) }}" class="buyer-button">Ver todos los productos</a></div>
        @endif
    </section>
</main>

@include('marketplace.partials.seller-invitation')

@endsection
