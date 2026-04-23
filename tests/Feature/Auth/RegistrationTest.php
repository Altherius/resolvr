<?php

use App\Models\Tenant;
use App\Models\User;
use Laravel\Fortify\Features;

beforeEach(function () {
    $this->skipUnlessFortifyHas(Features::registration());
});

test('registration screen can be rendered', function () {
    $response = $this->get(route('register'));

    $response->assertOk();
});

test('new users can register and provision a tenant', function () {
    $response = $this->post(route('register.store'), [
        'organization_name' => 'Acme Support',
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(route('dashboard', absolute: false));

    $user = User::where('email', 'test@example.com')->sole();
    expect($user->isAdmin())->toBeTrue()
        ->and($user->tenant)->not->toBeNull()
        ->and($user->tenant->name)->toBe('Acme Support')
        ->and(Tenant::count())->toBe(1);
});

test('registration fails without an organization name', function () {
    $response = $this->post(route('register.store'), [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $response->assertSessionHasErrors('organization_name');
    expect(Tenant::count())->toBe(0);
});
