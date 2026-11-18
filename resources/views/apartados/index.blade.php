@extends($sellerArea ? 'layouts.seller-panel' : 'layouts.marketplace')
@section('title', ($sellerArea ? 'Apartados recibidos' : 'Mis apartados') . ' | NexoEco')
@section($sellerArea ? 'seller-content' : 'content')
<div class="nexo-container commerce-page commerce-workspace growth-workspace">
    <x-seller-growth-hero eyebrow="Un paso más cerca de su compra" :title="$sellerArea ? 'Apartados recibidos' : 'Mis apartados'" :description="$sellerArea ? 'Consulte los apartados sin cobro y coordine la entrega con sus compradores.' : 'Consulte sus apartados, revisa las condiciones y acuerde la entrega con el vendedor.'" icon="bookmark" badge="Cada compra, en orden">
        <x-slot:actions><a class="seller-button secondary" href="{{ route($sellerArea ? 'vendedor.mensajes.index' : 'chat.index') }}"><x-seller-icon name="chat"/>{{ $sellerArea ? 'Mensajes de mi tienda' : 'Mis mensajes' }}</a></x-slot:actions>
        <x-slot:meta><span><x-seller-icon name="bookmark"/>{{ $apartados->total() }} {{ $apartados->total() === 1 ? 'apartado registrado' : 'apartados registrados' }}</span><span><x-seller-icon name="shield"/>Sus condiciones, siempre a la vista</span></x-slot:meta>
    </x-seller-growth-hero>
    @if(!$sellerArea && session('success'))<p class="commerce-alert" role="status">{{ session('success') }}</p>@endif
    @if(!$sellerArea && $errors->any())<div class="commerce-alert" role="alert">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif
    @if($sellerArea)
        <nav class="growth-shortcuts" aria-label="Herramientas de apartados"><a href="{{ route('vendedor.estadisticas.index') }}">Estadísticas de apartados ↗</a><a href="{{ route('vendedor.calendario') }}">Calendario y recordatorios · Pro ↗</a>@if(request('apartado'))<a href="{{ route('vendedor.apartados.index') }}">Ver todos mis apartados</a>@endif</nav>

    @endif
    <div class="commerce-section-heading"><div><span class="buyer-eyebrow">Sin perder los detalles</span><h2>{{ $sellerArea ? 'Apartados de sus compradores' : 'Historial de apartados' }}</h2></div><p>Los más recientes primero</p></div>
    <div class="commerce-list reservation-list">
        @forelse($apartados as $apartado)
            @php
                $image = $apartado->producto && !$apartado->producto->trashed() ? \App\Support\MarketplaceImage::url($apartado->producto->imagenPrincipal?->imagen_url ?: $apartado->producto->imagen_url) : null;
                $stateTone = $apartado->estado === 'pagado' ? 'success' : (in_array($apartado->estado, ['pendiente', 'procesando']) ? 'warning' : (in_array($apartado->estado, ['rechazado', 'revertido']) ? 'danger' : 'info'));
            @endphp
            <article class="commerce-card reservation-card">
                <header class="reservation-header"><span class="reservation-reference"><x-seller-icon name="bookmark"/>Apartado #{{ $apartado->id }}</span><time datetime="{{ $apartado->created_at->toIso8601String() }}">{{ $apartado->created_at->format('d/m/Y') }}</time></header>
                <div class="reservation-overview">
                    <span class="reservation-product-image">@if($image)<img src="{{ $image }}" alt="" loading="lazy">@else<x-seller-icon name="box"/>@endif</span>
                    <div class="reservation-product-copy"><span class="commerce-eyebrow">Producto apartado</span><h2>{{ $apartado->producto_nombre }}</h2><p>{{ $sellerArea ? 'Comprador: '.$apartado->buyer->name : 'Vendedor: '.$apartado->seller->name }}</p></div>
                    <span class="reservation-state" data-tone="{{ $stateTone }}"><x-seller-icon :name="$apartado->estado === 'pagado' ? 'check' : 'clock'"/>{{ $apartado->provider === 'directo' ? 'Apartado sin cobro' : (['pendiente' => 'Pendiente de pago', 'procesando' => 'Pago en proceso', 'pagado' => 'Apartado pagado', 'reembolsado' => 'Reembolsado', 'reembolso_parcial' => 'Reembolso parcial', 'rechazado' => 'Pago rechazado', 'revertido' => 'Pago revertido'][$apartado->estado] ?? $apartado->estado) }}</span>
                </div>
                @if($apartado->provider === 'directo')<div class="reservation-summary"><div><span>Modalidad</span><strong>Apartado gratuito · Trato directo con el vendedor</strong></div></div>@else
                <div class="reservation-summary"><div class="reservation-amount"><span>Anticipo del apartado</span><strong>${{ number_format((float) $apartado->monto, 2) }} <small>{{ $apartado->moneda }}</small></strong></div><div><span>Método de pago</span><strong>{{ $apartado->provider === 'mercadopago' ? 'Mercado Pago' : 'Método registrado' }}</strong></div><div><span>Referencia de pago</span><strong>{{ $apartado->mp_payment_id ?: 'Aún sin referencia de pago' }}</strong></div></div>
                @endif
                <details class="reservation-terms"><summary><span><x-seller-icon name="file"/>Condiciones acordadas</span><span class="reservation-details-toggle" aria-hidden="true">+</span></summary><p class="commerce-preline">{{ $apartado->condiciones }}</p></details>
                @if($sellerArea)<details class="growth-fulfillment"><summary>Seguimiento de entrega · {{ \App\Models\Apartado::FULFILLMENT_STATES[$apartado->fulfillment_status ?? 'pendiente'] }}</summary><form method="POST" action="{{ route('vendedor.apartados.seguimiento', $apartado) }}" class="seller-form">@csrf @method('PUT')<label for="fulfillment-{{ $apartado->id }}">Estado operativo</label><select id="fulfillment-{{ $apartado->id }}" name="fulfillment_status">@foreach(\App\Models\Apartado::FULFILLMENT_STATES as $key => $label)<option value="{{ $key }}" @selected(($apartado->fulfillment_status ?? 'pendiente') === $key)>{{ $label }}</option>@endforeach</select><label for="fulfillment-notes-{{ $apartado->id }}">Notas privadas del vendedor</label><textarea id="fulfillment-notes-{{ $apartado->id }}" name="seller_notes" maxlength="3000" rows="2">{{ $apartado->seller_notes }}</textarea>@if($subscription?->plan === 'pro')<div class="seller-fields"><div><label for="delivery-{{ $apartado->id }}">Fecha de entrega acordada</label><input id="delivery-{{ $apartado->id }}" name="delivery_at" type="datetime-local" value="{{ $apartado->delivery_at?->timezone('America/Mexico_City')->format('Y-m-d\TH:i') }}"></div><div><label for="followup-{{ $apartado->id }}">Recordatorio privado</label><input id="followup-{{ $apartado->id }}" name="follow_up_at" type="datetime-local" value="{{ $apartado->follow_up_at?->timezone('America/Mexico_City')->format('Y-m-d\TH:i') }}"><p class="seller-help">Recibirá una notificación dentro de NexoEco. No se envía un mensaje al comprador.</p></div></div>@else<p class="seller-help">Pro agrega fechas de entrega, calendario y recordatorios. El seguimiento de entrega está disponible sin suscripción.</p>@endif<p class="seller-help">Hora de Manzanillo. Estos datos no modifican las condiciones acordadas.</p><button class="seller-button secondary small" type="submit">Guardar seguimiento</button></form></details>@endif
                <div class="commerce-actions">
                    @if(!$sellerArea && $apartado->producto && !$apartado->producto->trashed())
                        <form method="POST" action="{{ route('chat.start', $apartado->producto) }}">@csrf<button class="seller-button secondary" type="submit">Hablar con el vendedor</button></form>
                    @else
                        <a href="{{ route($sellerArea ? 'vendedor.mensajes.index' : 'chat.index') }}" class="seller-button secondary">{{ $sellerArea ? 'Ver consultas de compradores' : 'Ver mis mensajes' }}</a>
                    @endif
                </div>
            </article>
        @empty
            <x-seller-growth-empty icon="bookmark" :title="$sellerArea ? 'Los apartados de sus compradores aparecerán aquí' : 'Todavía no ha apartado un producto'" :description="$sellerArea ? 'Active esta opción al publicar o editar un producto y define sus condiciones.' : 'Busque la opción «Apartar sin cobro» en los productos disponibles.'" />
        @endforelse
    </div>
    <div class="commerce-pagination">{{ $apartados->links() }}</div>
</div>
@endsection
