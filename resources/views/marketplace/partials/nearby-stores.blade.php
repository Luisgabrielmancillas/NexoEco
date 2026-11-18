<section id="tiendas-cercanas" class="nearby-section" aria-labelledby="nearby-title">
    <div class="buyer-section-heading"><div><span class="buyer-eyebrow">A unos pasos de su comunidad</span><h2 id="nearby-title">Tiendas cerca de usted</h2><p>Desde {{ $ubicacionComprador ? implode(', ', array_filter([$ubicacionComprador['colonia'] ?? null, $ubicacionComprador['ciudad'] ?? null])) : 'la ubicación que elijas' }} · Hasta {{ config('discovery.nearby_radius_km') }} km en línea recta.</p></div><button class="buyer-text-link" type="button" data-dialog-open="buyer-location-dialog">Cambiar ubicación</button></div>
    @if(!$ubicacionMapa)
        <div class="nearby-empty"><span class="directions-icon"><x-seller-icon name="pin"/></span><div><h3>Encuentre los negocios que tiene más cerca</h3><p>{{ $ubicacionComprador ? 'Su dirección está guardada. Añada el punto exacto en el mapa para calcular distancias y rutas.' : 'Guarde su ubicación en el mapa y descubre tiendas de su zona.' }}</p><button type="button" class="buyer-button" data-dialog-open="buyer-location-dialog">Elegir ubicación en el mapa</button></div></div>
    @elseif($tiendasCercanas->isEmpty())
        <div class="nearby-empty"><span class="directions-icon"><x-market-icon name="store"/></span><div><h3>Aún no encontramos tiendas a {{ config('discovery.nearby_radius_km') }} km de este punto</h3><p>Puede cambiar su ubicación o explorar todos los negocios de Manzanillo más abajo.</p><button type="button" class="buyer-button secondary" data-dialog-open="buyer-location-dialog">Revisar mi ubicación</button></div></div>
    @else
        <x-store-carousel id="nearby-store-track" label="Tiendas cerca de usted" variant="nearby" :view-all-url="route('comprador.tiendas', ['cercanas' => 1])">
            @foreach($tiendasCercanas as $nearbyStore)
                @include('marketplace.partials.nearby-store-card')
            @endforeach
        </x-store-carousel>
    @endif
</section>
