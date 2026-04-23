<?php

use App\Enums\UserRole;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('registers a tenant and returns an API token', function () {
    $response = $this->postJson(route('api.auth.register'), [
        'organization_name' => 'Acme Support',
        'name' => 'Jane Admin',
        'email' => 'jane@acme.test',
        'password' => 'password',
        'password_confirmation' => 'password',
        'device_name' => 'integration-test',
    ]);

    $response->assertCreated()
        ->assertJsonStructure(['token', 'user' => ['id', 'name', 'email', 'role'], 'tenant' => ['id', 'name', 'slug']])
        ->assertJsonPath('user.email', 'jane@acme.test')
        ->assertJsonPath('user.role', UserRole::Admin->value)
        ->assertJsonPath('tenant.name', 'Acme Support');

    expect(Tenant::count())->toBe(1)
        ->and(User::where('email', 'jane@acme.test')->sole()->isAdmin())->toBeTrue();
});

it('rejects registration with a weak/missing payload', function () {
    $this->postJson(route('api.auth.register'), [])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['organization_name', 'name', 'email', 'password']);
});

it('rejects duplicate email registrations globally', function () {
    User::factory()->create(['email' => 'taken@acme.test']);

    $this->postJson(route('api.auth.register'), [
        'organization_name' => 'Second Org',
        'name' => 'Someone',
        'email' => 'taken@acme.test',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertUnprocessable()->assertJsonValidationErrors('email');
});

it('logs in with valid credentials and issues a token', function () {
    $user = User::factory()->create([
        'email' => 'admin@acme.test',
        'password' => 'password',
    ]);

    $response = $this->postJson(route('api.auth.login'), [
        'email' => 'admin@acme.test',
        'password' => 'password',
        'device_name' => 'cli',
    ]);

    $response->assertOk()
        ->assertJsonStructure(['token', 'user', 'tenant'])
        ->assertJsonPath('user.email', $user->email);
});

it('rejects login with a wrong password', function () {
    User::factory()->create([
        'email' => 'admin@acme.test',
        'password' => 'password',
    ]);

    $this->postJson(route('api.auth.login'), [
        'email' => 'admin@acme.test',
        'password' => 'wrong-password',
    ])->assertUnprocessable()->assertJsonValidationErrors('email');
});

it('returns the authenticated tenant profile', function () {
    $user = User::factory()->create();
    $token = $user->createToken('test')->plainTextToken;

    $this->withHeader('Authorization', 'Bearer '.$token)
        ->getJson(route('api.tenants.profile'))
        ->assertOk()
        ->assertJsonPath('data.id', $user->tenant->uuid)
        ->assertJsonPath('data.name', $user->tenant->name);
});

it('blocks unauthenticated access to the tenant profile', function () {
    $this->getJson(route('api.tenants.profile'))->assertUnauthorized();
});

it('isolates tenants: token from tenant A returns only A\'s profile', function () {
    $tenantA = Tenant::factory()->create(['name' => 'Tenant A']);
    $tenantB = Tenant::factory()->create(['name' => 'Tenant B']);

    $userA = User::factory()->for($tenantA)->create();
    User::factory()->for($tenantB)->create();

    $tokenA = $userA->createToken('test')->plainTextToken;

    $this->withHeader('Authorization', 'Bearer '.$tokenA)
        ->getJson(route('api.tenants.profile'))
        ->assertOk()
        ->assertJsonPath('data.name', 'Tenant A')
        ->assertJsonMissing(['name' => 'Tenant B']);
});

it('revokes the current token on logout', function () {
    $user = User::factory()->create();
    $token = $user->createToken('test')->plainTextToken;

    $this->withHeader('Authorization', 'Bearer '.$token)
        ->postJson(route('api.auth.logout'))
        ->assertOk();

    $this->withHeader('Authorization', 'Bearer '.$token)
        ->getJson(route('api.tenants.profile'))
        ->assertUnauthorized();
});
