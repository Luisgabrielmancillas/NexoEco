<div data-site-messages data-feed="{{ route('site-messages.index') }}" data-seen="{{ url('/pagina/mensajes') }}" data-surface="{{ request()->routeIs('vendedor.dashboard') ? 'seller-dashboard' : (auth()->check() ? 'buyer-dashboard' : 'public') }}">
    <div class="site-notices" data-site-notices aria-live="polite" hidden></div>
    <dialog class="site-announcement" data-site-announcement aria-labelledby="site-announcement-title">
        <button type="button" data-site-close aria-label="Cerrar anuncio" autofocus>×</button>
        <img data-site-image alt="" hidden>
        <div class="site-announcement-content"><h2 id="site-announcement-title"></h2><p data-site-body></p><div class="site-message-buttons" data-site-buttons></div></div>
    </dialog>
</div>
