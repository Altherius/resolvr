<?php

use App\Enums\DocumentStatus;
use App\Enums\MessageRole;
use App\Enums\UserRole;
use App\Models\Conversation;
use App\Models\Document;
use App\Models\Message;
use App\Models\Tenant;
use App\Models\UsageLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('creates a tenant with generated uuid, signing_secret, and default settings', function () {
    $tenant = Tenant::factory()->create();

    expect($tenant->uuid)->not->toBeEmpty()
        ->and($tenant->signing_secret)->not->toBeEmpty()
        ->and($tenant->settings)->toMatchArray(['ai_tone' => 'professional', 'language' => 'en']);
});

it('encrypts the signing_secret at rest', function () {
    $tenant = Tenant::factory()->create(['signing_secret' => 'plain-secret-value']);

    $raw = DB::table('tenants')->where('id', $tenant->id)->value('signing_secret');

    expect($raw)->not->toBe('plain-secret-value')
        ->and($tenant->fresh()->signing_secret)->toBe('plain-secret-value');
});

it('keeps user email globally unique across tenants', function () {
    $tenantA = Tenant::factory()->create();
    $tenantB = Tenant::factory()->create();

    User::factory()->for($tenantA)->create(['email' => 'alice@example.com']);

    expect(fn () => User::factory()->for($tenantB)->create(['email' => 'alice@example.com']))
        ->toThrow(Illuminate\Database\UniqueConstraintViolationException::class);
});

it('casts user role to the UserRole enum', function () {
    $admin = User::factory()->admin()->create();

    expect($admin->role)->toBe(UserRole::Admin)
        ->and($admin->isAdmin())->toBeTrue();
});

it('exposes tenant relations for users, documents, conversations, and usage logs', function () {
    $tenant = Tenant::factory()->create();
    User::factory()->for($tenant)->count(2)->create();
    Document::factory()->for($tenant)->count(3)->create();
    $conversation = Conversation::factory()->for($tenant)->create();
    UsageLog::factory()->for($tenant)->for($conversation)->create();

    expect($tenant->users)->toHaveCount(2)
        ->and($tenant->documents)->toHaveCount(3)
        ->and($tenant->conversations)->toHaveCount(1)
        ->and($tenant->usageLogs)->toHaveCount(1);
});

it('casts document status to the DocumentStatus enum', function () {
    $document = Document::factory()->processed()->create();

    expect($document->status)->toBe(DocumentStatus::Completed)
        ->and($document->processed_at)->not->toBeNull();
});

it('soft-deletes documents and keeps the row', function () {
    $document = Document::factory()->create();
    $document->delete();

    expect(Document::find($document->id))->toBeNull()
        ->and(Document::withTrashed()->find($document->id))->not->toBeNull();
});

it('soft-deletes conversations and keeps the row', function () {
    $conversation = Conversation::factory()->create();
    $conversation->delete();

    expect(Conversation::find($conversation->id))->toBeNull()
        ->and(Conversation::withTrashed()->find($conversation->id))->not->toBeNull();
});

it('links messages to a conversation and casts role/tokens', function () {
    $conversation = Conversation::factory()->create();
    $assistant = Message::factory()->for($conversation)->fromAssistant()->create();

    expect($assistant->role)->toBe(MessageRole::Assistant)
        ->and($assistant->conversation->is($conversation))->toBeTrue()
        ->and($assistant->input_tokens)->toBeInt()
        ->and($assistant->cache_read_input_tokens)->toBeInt();
});

it('records usage logs tied to tenant, conversation, and message', function () {
    $tenant = Tenant::factory()->create();
    $conversation = Conversation::factory()->for($tenant)->create();
    $message = Message::factory()->for($conversation)->fromAssistant()->create();

    $log = UsageLog::factory()
        ->for($tenant)
        ->for($conversation)
        ->for($message)
        ->create();

    expect($log->tenant->is($tenant))->toBeTrue()
        ->and($log->conversation->is($conversation))->toBeTrue()
        ->and($log->message->is($message))->toBeTrue()
        ->and($log->created_at)->not->toBeNull();
});

it('cascades delete from tenant to its data', function () {
    $tenant = Tenant::factory()->create();
    $user = User::factory()->for($tenant)->create();
    $document = Document::factory()->for($tenant)->create();
    $conversation = Conversation::factory()->for($tenant)->create();
    $message = Message::factory()->for($conversation)->create();
    $log = UsageLog::factory()->for($tenant)->for($conversation)->for($message)->create();

    $tenant->delete();

    expect(User::find($user->id))->toBeNull()
        ->and(Document::withTrashed()->find($document->id))->toBeNull()
        ->and(Conversation::withTrashed()->find($conversation->id))->toBeNull()
        ->and(Message::find($message->id))->toBeNull()
        ->and(UsageLog::find($log->id))->toBeNull();
});

it('prevents cross-tenant document access through the tenant relation (isolation)', function () {
    $tenantA = Tenant::factory()->create();
    $tenantB = Tenant::factory()->create();

    Document::factory()->for($tenantA)->count(2)->create();
    Document::factory()->for($tenantB)->count(3)->create();

    expect($tenantA->documents()->pluck('tenant_id')->unique()->all())->toBe([$tenantA->id])
        ->and($tenantB->documents()->pluck('tenant_id')->unique()->all())->toBe([$tenantB->id])
        ->and($tenantA->documents)->toHaveCount(2)
        ->and($tenantB->documents)->toHaveCount(3);
});

it('prevents cross-tenant conversation access through the tenant relation (isolation)', function () {
    $tenantA = Tenant::factory()->create();
    $tenantB = Tenant::factory()->create();

    Conversation::factory()->for($tenantA)->count(2)->create();
    Conversation::factory()->for($tenantB)->count(1)->create();

    expect($tenantA->conversations->pluck('tenant_id')->unique()->all())->toBe([$tenantA->id])
        ->and($tenantB->conversations->pluck('tenant_id')->unique()->all())->toBe([$tenantB->id]);
});
