<?php
use App\Models\{User, TiposUsuario, Categoria, Apartado, SellerAutomation, SellerSubscription, SellerStoreDesign, ReporteContenido};
use App\Services\SellerChatAutomation;
use Illuminate\Support\Facades\Http;
use Tests\Support\BuyerDatabase;

beforeEach(function () {
    BuyerDatabase::migrate();
    Http::preventStrayRequests();
    foreach (['comprador', 'vendedor', 'moderador'] as $role) {
        $type = TiposUsuario::create(['nombre_tipo' => $role]);
        $user = User::create(['name' => $role, 'email' => $role.'@revision.test', 'password' => 'password', 'activo' => true, 'email_verified_at' => now()]);
        $user->tipos_usuario()->attach($type);
        $this->{$role} = $user;
    }
    $this->shop = $this->vendedor->tiendas()->create(['nombre_tienda' => 'Tienda de prueba', 'giro' => 'Artesanías', 'latitud' => 19.05, 'longitud' => -104.31]);
    $category = Categoria::firstOrCreate(['nombre_categoria' => 'Cerámica']);
    $this->product = $this->shop->productos()->create(['nombre_producto' => 'Producto de prueba', 'codigo_producto' => 'REVISION', 'descripcion' => 'Descripción', 'precio' => 200, 'id_categoria' => $category->getKey(), 'apartados_activos' => true, 'apartado_monto' => 50, 'apartado_condiciones' => 'Confirmar disponibilidad por chat.']);
});

function revisionPlan($test): void {
    SellerSubscription::create(['user_id' => $test->vendedor->id, 'plan' => 'pro', 'amount' => 299, 'status' => 'authorized', 'paid_until' => now()->addMonth()]);
}

test('revision reservations are free idempotent and ignore injected payment fields', function () {
    $this->actingAs($this->comprador);
    foreach (range(1, 2) as $attempt) {
        $this->post(route('apartados.store', $this->product), ['acepto_condiciones' => 1, 'monto' => 999, 'provider' => 'mercadopago', 'seller_id' => $this->comprador->id])->assertRedirect(route('apartados.index'));
    }
    expect(Apartado::count())->toBe(1);
    $item = Apartado::firstOrFail();
    expect($item->provider)->toBe('directo')->and((float) $item->monto)->toBe(0.0)->and($item->seller_id)->toBe($this->vendedor->id);
    $this->get(route('apartados.index'))->assertOk()->assertSee('Apartado sin cobro')->assertDontSee('Continuar en Mercado Pago');
    $this->post(route('apartados.resume', $item))->assertRedirect(route('apartados.index'));
    Http::assertNothingSent();
    $this->actingAs($this->vendedor)->post(route('apartados.store', $this->product), ['acepto_condiciones' => 1])->assertForbidden();
});

test('revision location reaches public products stores and seller area', function () {
    $this->actingAs($this->vendedor)->postJson(route('marketplace.ubicacion.update'), ['ciudad' => 'Manzanillo', 'estado' => 'Colima', 'colonia' => 'Ubicación persistente', 'latitud' => 19.06, 'longitud' => -104.30])->assertOk();
    foreach ([route('productos.show', $this->product), route('tiendas.show', $this->shop), route('vendedor.herramientas.index')] as $url) {
        $this->get($url)->assertOk()->assertViewHas('ubicacionComprador', fn ($location) => $location['colonia'] === 'Ubicación persistente');
    }
});

test('revision owners cannot favorite their own products', function () {
    $this->actingAs($this->vendedor)->postJson(route('comprador.favoritos.store', ['productos', $this->product->getKey()]))->assertForbidden();
    $this->assertDatabaseCount('productos_favoritos', 0);
});

test('revision per day hours validate and handle overnight shifts', function () {
    revisionPlan($this);
    $schedule = collect(range(1,7))->mapWithKeys(fn ($day) => [$day => ['start' => '09:00', 'end' => '18:00']])->all();
    $schedule[1] = ['start' => '22:00', 'end' => '02:00'];
    $schedule[2] = ['start' => '12:00', 'end' => '15:00'];
    $this->actingAs($this->vendedor)->put(route('vendedor.herramientas.automatizaciones'), ['kind' => 'away', 'enabled' => 1, 'body' => 'Gracias por su mensaje.', 'hours' => ['days' => [1,2], 'schedule' => $schedule]])->assertSessionHasNoErrors();
    $hours = SellerAutomation::firstOrFail()->hours;
    foreach (['2026-11-17 01:00' => true, '2026-11-17 10:00' => false, '2026-11-17 13:00' => true, '2026-11-18 13:00' => false] as $time => $open) {
        $this->travelTo(\Carbon\Carbon::parse($time, 'America/Mexico_City'));
        expect(app(SellerChatAutomation::class)->isOpen($hours))->toBe($open);
    }
    $schedule[2]['end'] = '12:00';
    $this->put(route('vendedor.herramientas.automatizaciones'), ['kind' => 'away', 'enabled' => 1, 'body' => 'Respuesta', 'hours' => ['days' => [2], 'schedule' => $schedule]])->assertSessionHasErrors('hours.schedule.2.end');
});

test('revision moderation can inspect disable and delete automation without seller bypass', function () {
    revisionPlan($this);
    $automation = SellerAutomation::create(['user_id' => $this->vendedor->id, 'kind' => 'welcome', 'enabled' => true, 'body' => 'Mensaje para revisión.']);
    $this->actingAs($this->comprador)->get(route('moderador.automatizaciones'))->assertForbidden();
    $this->actingAs($this->moderador)->get(route('moderador.automatizaciones'))->assertOk()->assertSee('Mensaje para revisión.');
    $this->post(route('moderador.automatizaciones.moderar', $automation), ['accion' => 'desactivar', 'motivo' => 'Contenido que requiere revisión.'])->assertSessionHasNoErrors();
    expect($automation->fresh()->enabled)->toBeFalse()->and($automation->fresh()->moderation_blocked)->toBeTrue();
    $this->actingAs($this->vendedor)->put(route('vendedor.herramientas.automatizaciones'), ['kind' => 'welcome', 'enabled' => 1, 'body' => 'Intento de reactivación.'])->assertSessionHasErrors('body');
    $this->actingAs($this->moderador)->post(route('moderador.automatizaciones.moderar', $automation), ['accion' => 'eliminar', 'motivo' => 'Contenido inapropiado confirmado.'])->assertSessionHasNoErrors();
    expect(SellerAutomation::count())->toBe(0);
});

test('revision story and customization enforce word and paid plan limits', function () {
    $data = ['theme' => 'bosque', 'tagline' => 'Presentación', 'story' => str_repeat('palabra ', 301), 'layout' => 'clasico'];
    $this->actingAs($this->vendedor)->put(route('vendedor.herramientas.personalizacion'), $data)->assertSessionHasErrors('plan');
    revisionPlan($this);
    $this->put(route('vendedor.herramientas.personalizacion'), $data)->assertSessionHasErrors('story');
    $data['story'] = str_repeat('palabra ', 300);
    $this->put(route('vendedor.herramientas.personalizacion'), $data)->assertSessionHasNoErrors();
    $this->get(route('tiendas.show', $this->shop))->assertOk()->assertSee('data-story-toggle', false);
    SellerSubscription::query()->update(['paid_until' => now()->subDay()]);
    $this->get(route('tiendas.show', $this->shop))->assertOk()->assertDontSee('data-story-toggle', false)->assertDontSee('store-theme-bosque');
});

test('revision logout pages cannot be cached and protected routes reject previous sessions', function () {
    $this->actingAs($this->vendedor)->get(route('vendedor.herramientas.index'))->assertOk()->assertHeader('Cache-Control', 'max-age=0, must-revalidate, no-cache, no-store, private');
    $this->post(route('logout'))->assertRedirect('/');
    $this->get(route('vendedor.herramientas.index'))->assertRedirect(route('login'));
});

test('revision validation and account verification remain Spanish without navigation', function () {
    $response = $this->actingAs($this->comprador)->postJson(route('marketplace.ubicacion.update'), ['ciudad' => '', 'estado' => '']);
    $response->assertUnprocessable()->assertDontSee('The ')->assertDontSee('required');
    $this->comprador->forceFill(['email_verified_at' => null])->save();
    $this->get(route('verification.notice'))->assertOk()->assertDontSee('class="market-header"', false)->assertDontSee('class="market-search"', false);
});

test('revision report counters update after resolution and repeated reporting', function () {
    $data = ['categoria' => 'spam', 'motivo' => 'Publicación con contenido no permitido.'];
    $this->actingAs($this->comprador)->post(route('comprador.reportes.store', ['productos', $this->product->getKey()]), $data)->assertRedirect();
    $report = ReporteContenido::firstOrFail();
    $this->actingAs($this->moderador)->getJson(route('moderador.contadores'))->assertOk()->assertJsonPath('reportes', 1);
    $this->post(route('moderador.reportes.resolve', $report), ['respuesta' => 'Se revisó la publicación reportada.'])->assertSessionHasNoErrors();
    $this->getJson(route('moderador.contadores'))->assertJsonPath('reportes', 0);
    $this->actingAs($this->comprador)->post(route('comprador.reportes.store', ['productos', $this->product->getKey()]), $data)->assertRedirect();
    $this->actingAs($this->moderador)->getJson(route('moderador.contadores'))->assertJsonPath('reportes', 1);
    expect(ReporteContenido::count())->toBe(1);
});

test('revision SQL injection payload remains a literal search and invalid filters are rejected', function () {
    $payload = "' OR 1=1 --";
    $this->actingAs($this->moderador)->get(route('moderador.publicaciones', ['q' => $payload]))->assertOk()->assertViewHas('productos', fn ($items) => $items->total() === 0);
    $this->getJson(route('moderador.publicaciones', ['estado' => $payload]))->assertUnprocessable();
    $this->actingAs($this->comprador)->getJson(route('comprador.dashboard', ['categoria' => $payload]))->assertUnprocessable();
    expect(\App\Models\Producto::count())->toBe(1)->and(User::count())->toBe(3);
});
