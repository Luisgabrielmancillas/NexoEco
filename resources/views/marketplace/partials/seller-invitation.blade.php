@guest
<dialog id="vende-con-nosotros-modal" class="seller-invitation" data-seller-invitation aria-labelledby="seller-invitation-title" aria-describedby="seller-invitation-description">
    <button type="button" class="seller-invitation-close" data-promo-close aria-label="Minimizar invitación para vender" autofocus><x-market-icon name="close"/></button>
    <span class="seller-invitation-icon"><x-market-icon name="store"/></span>
    <span class="seller-invitation-eyebrow">Su negocio, más cerca</span>
    <h2 id="seller-invitation-title">¡Haga crecer su negocio local!</h2>
    <p id="seller-invitation-description">Únete a NexoEco, publica sus productos y conecta con clientes de su comunidad.</p>
    <a href="{{ route('vendedor.register') }}" class="buyer-button">Comenzar a vender <span aria-hidden="true">→</span></a>
    <p class="seller-invitation-hint">Puede cerrar esta ventana y volver desde el botón de la esquina.</p>
</dialog>
@endguest
