<?php

use App\Models\Account;
use App\Models\LedgerEntry;
use App\Models\User;

beforeEach(function () {
    $this->actingAs(User::factory()->create(), 'sanctum');
});

it('transfers funds atomically and creates paired ledger entries', function () {
    $source = Account::factory()->create(['balance_cents' => 10_000]);
    $destination = Account::factory()->create(['balance_cents' => 1_000]);

    $response = $this->postJson('/api/v1/transfers', [
        'source_account_id' => $source->id,
        'destination_account_id' => $destination->id,
        'amount_cents' => 4_000,
        'description' => 'Rent split',
    ]);

    $response->assertCreated()
        ->assertJsonPath('source.balance_cents', 6_000)
        ->assertJsonPath('destination.balance_cents', 5_000);

    expect($source->refresh()->balance_cents)->toBe(6_000)
        ->and($destination->refresh()->balance_cents)->toBe(5_000);

    $entries = LedgerEntry::query()
        ->where('reference', $response->json('reference'))
        ->orderBy('id')
        ->get();

    expect($entries)->toHaveCount(2)
        ->and($entries[0]->type->value)->toBe('transfer_out')
        ->and($entries[0]->amount_cents)->toBe(-4_000)
        ->and($entries[1]->type->value)->toBe('transfer_in')
        ->and($entries[1]->amount_cents)->toBe(4_000);
});

it('replays an idempotent transfer without moving funds twice', function () {
    $source = Account::factory()->create(['balance_cents' => 10_000]);
    $destination = Account::factory()->create(['balance_cents' => 0]);
    $headers = ['Idempotency-Key' => 'transfer-001'];
    $payload = [
        'source_account_id' => $source->id,
        'destination_account_id' => $destination->id,
        'amount_cents' => 2_500,
    ];

    $first = $this->postJson('/api/v1/transfers', $payload, $headers)->assertCreated();
    $second = $this->postJson('/api/v1/transfers', $payload, $headers)->assertOk();

    expect($second->json('reference'))->toBe($first->json('reference'))
        ->and($source->refresh()->balance_cents)->toBe(7_500)
        ->and($destination->refresh()->balance_cents)->toBe(2_500)
        ->and(LedgerEntry::query()->count())->toBe(2);
});

it('returns 409 and moves nothing when the source has insufficient funds', function () {
    $source = Account::factory()->create(['balance_cents' => 1_000]);
    $destination = Account::factory()->create(['balance_cents' => 0]);

    $this->postJson('/api/v1/transfers', [
        'source_account_id' => $source->id,
        'destination_account_id' => $destination->id,
        'amount_cents' => 5_000,
    ])->assertStatus(409);

    expect($source->refresh()->balance_cents)->toBe(1_000)
        ->and($destination->refresh()->balance_cents)->toBe(0)
        ->and(LedgerEntry::query()->count())->toBe(0);
});

it('returns 409 and moves nothing when the destination is frozen', function () {
    $source = Account::factory()->create(['balance_cents' => 10_000]);
    $destination = Account::factory()->frozen()->create();

    $this->postJson('/api/v1/transfers', [
        'source_account_id' => $source->id,
        'destination_account_id' => $destination->id,
        'amount_cents' => 1_000,
    ])->assertStatus(409);

    expect($source->refresh()->balance_cents)->toBe(10_000)
        ->and($destination->refresh()->balance_cents)->toBe(0)
        ->and(LedgerEntry::query()->count())->toBe(0);
});

it('rejects a transfer to the same account with 422', function () {
    $account = Account::factory()->create(['balance_cents' => 10_000]);

    $this->postJson('/api/v1/transfers', [
        'source_account_id' => $account->id,
        'destination_account_id' => $account->id,
        'amount_cents' => 1_000,
    ])->assertUnprocessable()
        ->assertJsonValidationErrors('destination_account_id');
});
