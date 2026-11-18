<div id="entrega" class="product-contact-area">
    @if($errors->any())<div class="commerce-alert" role="alert">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif
    @if(auth()->id() !== $producto->tienda?->id_vendedor)
        <section class="product-chat-card">
            <div class="product-contact-heading"><span class="product-icon-circle"><x-market-icon name="chat"/></span><div><h2>¿Le interesa? Hablemos.</h2><p>Consulte la disponibilidad, detalles y opciones de entrega.</p></div></div>
            <form method="POST" action="{{ route('chat.start', $producto) }}">@csrf<button class="product-action product-action-chat" type="submit"><x-market-icon name="chat"/>Chatear con el vendedor <span aria-hidden="true">→</span></button></form>
            <p class="product-action-note">Conversación privada, directamente con quien vende.</p>
        </section>
        @if($producto->apartados_activos)
            <section class="product-reservation-card">
                <span class="product-option-badge">Apartado gratuito</span>
                <h2>Apartar sin cobro</h2><p>Confirme la disponibilidad y acuerde la entrega directamente con el vendedor. La plataforma no realiza cobros por este apartado.</p>
                <details class="product-reservation-terms"><summary>Condiciones del vendedor</summary><p>{{ $producto->apartado_condiciones }}</p></details>
                <form method="POST" action="{{ route('apartados.store', $producto) }}">@csrf<label class="commerce-consent"><input type="checkbox" name="acepto_condiciones" value="1" required> He leído y acepto las condiciones del apartado.</label><button class="product-action product-action-payment" type="submit">Apartar sin cobro</button></form>
            </section>
        @endif
    @else
        <section class="product-chat-card"><div class="product-contact-heading"><span class="product-icon-circle"><x-market-icon name="store"/></span><div><h2>Este es uno de sus productos</h2><p>Atienda las consultas o actualice los detalles de su publicación.</p></div></div><a class="product-action product-action-chat" href="{{ route('vendedor.mensajes.index') }}"><x-market-icon name="chat"/>Ver mensajes de mis compradores <span aria-hidden="true">→</span></a><a class="product-owner-edit" href="{{ route('vendedor.productos.edit', $producto) }}">Editar producto</a></section>
    @endif
</div>
