<?php

use App\Models\TiposUsuario;
use App\Models\User;
use Tests\Support\BuyerDatabase;

beforeEach(function () {
    BuyerDatabase::migrate();
    $type = TiposUsuario::create(['nombre_tipo' => 'administrador']);
    $this->admin = User::create(['name' => 'Administración QA', 'email' => 'audit@example.test', 'password' => 'Audit-test-123!', 'activo' => true, 'email_verified_at' => now()]);
    $this->admin->tipos_usuario()->attach($type);
});

test('role management is disabled even for administrators', function () {
    $this->actingAs($this->admin);
    $role = $this->admin->tipos_usuario()->first();
    foreach (['index', 'create'] as $action) $this->get(route('tipos-usuario.'.$action))->assertForbidden();
    foreach (['show', 'edit'] as $action) $this->get(route('tipos-usuario.'.$action, $role))->assertForbidden();
    $this->post(route('tipos-usuario.store'), ['nombre_tipo' => 'Nuevo rol'])->assertForbidden();
    $this->put(route('tipos-usuario.update', $role), ['nombre_tipo' => 'Otro rol'])->assertForbidden();
    $this->patch(route('tipos-usuario.update', $role), ['nombre_tipo' => 'Otro rol'])->assertForbidden();
    $this->delete(route('tipos-usuario.destroy', $role))->assertForbidden();
    expect(TiposUsuario::count())->toBe(1);
    expect($role->fresh()->nombre_tipo)->toBe('administrador');
    $this->get(route('administrador.dashboard'))->assertOk()->assertDontSee('Tipos de cuenta');
});
test('public plans use configured prices and do not promise an unimplemented free trial', function () {
    $this->get(route('vender'))->assertOk()->assertSee(config('subscriptions.plans.impulso.price'))
        ->assertSee(config('subscriptions.plans.pro.price'))->assertSee('Impulso')->assertSee('Pro')
        ->assertDontSee('14 días')->assertDontSee('href="#"', false);
});

test('password recovery and failed login communicate in Spanish even with an English app locale', function () {
    app()->setLocale('en');
    $this->get(route('password.request'))->assertOk()->assertSee('Recuperar contraseña')->assertSee('lang="es"', false);
    $this->from(route('login'))->post(route('login'), ['email' => $this->admin->email, 'password' => 'incorrecta'])
        ->assertSessionHasErrors(['email' => 'El correo o la contraseña no son correctos. Revise sus datos e intente de nuevo.']);
    $this->post(route('password.email'), ['email' => 'no-existe@example.test'])
        ->assertSessionHasErrors(['email' => 'No encontramos una cuenta con ese correo. Revise la dirección o cree una cuenta.']);
});

test('a mail transport outage keeps recovery retryable without an error page', function () {
    \Illuminate\Support\Facades\Password::shouldReceive('sendResetLink')->once()
        ->with(['email' => $this->admin->email])
        ->andThrow(new \Symfony\Component\Mailer\Exception\TransportException('Simulated mail outage'));
    $this->from(route('password.request'))->post(route('password.email'), ['email' => $this->admin->email])
        ->assertRedirect(route('password.request'))
        ->assertSessionHasErrors(['email' => 'No pudimos enviar el correo de recuperación. Intenta de nuevo en unos momentos.'])
        ->assertSessionHasInput('email', $this->admin->email);
});
