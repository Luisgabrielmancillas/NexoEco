<?php

use App\Models\SiteMessage;
use App\Models\TiposUsuario;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Str;
use Tests\Support\BuyerDatabase;

beforeEach(function () {
    BuyerDatabase::migrate();
    Artisan::call('migrate', ['--force' => true, '--path' => 'database/migrations/2026_12_01_000000_create_site_messages.php']);
    SiteMessage::query()->delete();
    foreach (['administrador', 'moderador', 'comprador', 'vendedor'] as $role) TiposUsuario::create(['nombre_tipo' => $role]);
    $this->account = function ($role) {
        $user = User::create(['name' => 'Prueba', 'email' => Str::uuid().'@example.test', 'password' => 'Password123!', 'email_verified_at' => now(), 'activo' => true]);
        $user->tipos_usuario()->attach(TiposUsuario::where('nombre_tipo', $role)->value('id_tipo_usuario'));
        return $user;
    };
    $this->payload = ['title' => 'Nueva temporada', 'body' => 'Conoce nuestros productos', 'enabled' => 1, 'audience' => 'all', 'frequency' => 'once', 'max_views' => 2, 'delay_seconds' => 0, 'interval_seconds' => 60];
});

test('admin can create edit and delete messages and render the forms', function () {
    $this->actingAs(($this->account)('administrador'));
    $this->get('/admin/pagina/announcement/crear')->assertOk()->assertSee('Vista previa');
    $this->post('/admin/pagina/announcement', [...$this->payload, 'buttons' => [['label' => 'Productos', 'url' => '/comprador/dashboard#productos']]])->assertSessionHasNoErrors()->assertRedirect();
    $message = SiteMessage::firstOrFail();
    $this->get('/admin/pagina/announcement')->assertOk()->assertSee('Nueva temporada');
    $this->get("/admin/pagina/announcement/{$message->id}/editar")->assertOk();
    $this->put("/admin/pagina/announcement/{$message->id}", [...$this->payload, 'title' => 'Actualizado'])->assertSessionHasNoErrors();
    expect($message->fresh()->title)->toBe('Actualizado');
    $this->delete("/admin/pagina/announcement/{$message->id}")->assertRedirect();
    expect(SiteMessage::count())->toBe(0);
});

test('staff are excluded from the feed and members cannot administer messages', function ($role) {
    $this->actingAs(($this->account)($role));
    if (in_array($role, ['administrador', 'moderador'])) $this->getJson('/pagina/mensajes')->assertForbidden();
    if ($role !== 'administrador') {
        $this->get('/admin/pagina/notice')->assertForbidden();
        $this->post('/admin/pagina/announcement', $this->payload)->assertForbidden();
    }
})->with(['administrador', 'moderador', 'comprador', 'vendedor']);

test('notices are restricted to dashboards and scheduling hides inactive content', function () {
    $this->actingAs(($this->account)('comprador'));
    SiteMessage::create([...$this->payload, 'kind' => 'notice']);
    SiteMessage::create([...$this->payload, 'kind' => 'announcement', 'starts_at' => now()->addHour()]);
    SiteMessage::create([...$this->payload, 'kind' => 'announcement', 'ends_at' => now()->subMinute()]);
    $this->getJson('/pagina/mensajes')->assertJsonCount(0, 'messages');
    $this->getJson('/pagina/mensajes?surface=buyer-dashboard')->assertJsonCount(1, 'messages');
});

test('once and limited frequencies are enforced on the server', function ($frequency, $limit) {
    $this->actingAs(($this->account)('comprador'));
    $message = SiteMessage::create([...$this->payload, 'kind' => 'announcement', 'frequency' => $frequency]);
    for ($i = 0; $i < $limit; $i++) $this->postJson("/pagina/mensajes/{$message->id}/visto", ['visit' => Str::uuid()])->assertJson(['allowed' => true]);
    $this->postJson("/pagina/mensajes/{$message->id}/visto", ['visit' => Str::uuid()])->assertJson(['allowed' => false]);
})->with([['once', 1], ['limited', 2]]);

test('unsafe button destinations are rejected and mexico city dates are stored in utc', function () {
    $this->actingAs(($this->account)('administrador'));
    $this->post('/admin/pagina/announcement', [...$this->payload, 'buttons' => [['label' => 'Ir', 'url' => '//evil.test']]])->assertSessionHasErrors('buttons.0.url');
    $this->post('/admin/pagina/announcement', [...$this->payload, 'starts_at' => '2026-12-02T10:00', 'ends_at' => '2026-12-02T12:00'])->assertSessionHasNoErrors();
    expect(SiteMessage::firstOrFail()->starts_at->format('Y-m-d H:i'))->toBe('2026-12-02 16:00');
});

test('weekday and daily hours use mexico city time and expire at the exact end', function () {
    $this->travelTo(\Illuminate\Support\Carbon::parse('2026-12-01 16:00:00', 'UTC'));
    $message = SiteMessage::create([...$this->payload, 'kind' => 'announcement', 'weekdays' => [2], 'daily_start' => '10:00:00', 'daily_end' => '11:00:00']);
    expect($message->activeNow())->toBeTrue();
    $this->travel(1)->hours();
    expect($message->activeNow())->toBeFalse();
    $message->daily_end = null;
    $message->weekdays = [3];
    expect($message->activeNow())->toBeFalse();
    $this->travelBack();
});

test('notice editor and empty list render the redesigned sections', function () {
    $this->actingAs(($this->account)('administrador'));
    $this->get('/admin/pagina/notice')->assertOk()->assertSee('Tu próximo aviso empieza aquí')->assertSee('message-empty', false);
    $this->get('/admin/pagina/notice/crear')->assertOk()->assertSee('El contenido de tu mensaje')->assertSee('Vista previa en vivo')->assertSee('message-editor-layout', false);
});

test('whatsapp is hidden for staff and remains available for marketplace members', function ($role, $visible) {
    config(['support.whatsapp' => '525512345678']);
    $this->actingAs(($this->account)($role));
    $component = $this->blade('<x-floating-support />');
    if ($visible) $component->assertSee('https://wa.me/525512345678', false);
    else $component->assertDontSee('https://wa.me/', false)->assertDontSee('floating-actions', false);
})->with([['administrador', false], ['moderador', false], ['comprador', true], ['vendedor', true]]);
