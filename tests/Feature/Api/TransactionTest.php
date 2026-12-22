<?php

use App\Models\Account;
use App\Models\User;

beforeEach(function () {
    $this->actingAs(User::factory()->create(), 'sanctum');
});

it('records a deposit and updates the balance', function () {
    $account = Account::factory()->create(['balance_cents' => 10_000]);

    $response = $this->postJson("/api/v1/accounts/{$account->id}/deposits", [
        'amount_cents' => 5_000,
        'description' => 'Payroll',
    ]);

    $response->assertCreated()
        ->assertJsonPath('data.type', 'deposit')
        ->assertJsonPath('data.amount_cents', 5_000)
        ->assertJsonPath('data.balance_after_cents', 15_000)
        ->assertJsonPath('account.balance_cents', 15_000);

    expect($account->refresh()->balance_cents)->toBe(15_000);
});

it('replays an idempotent deposit without crediting twice', function () {
    $account = Account::factory()->create(['balance_cents' => 0]);
    $headers = ['Idempotency-Key' => 'deposit-001'];

    $first = $this->postJson("/api/v1/accounts/{$account->id}/deposits", [
        'amount_cents' => 7_500,
    ], $headers)->assertCreated();

    $second = $this->postJson("/api/v1/accounts/{$account->id}/deposits", [
        'amount_cents' => 7_500,
    ], $headers)->assertOk();

    expect($second->json('data.id'))->toBe($first->json('data.id'))
        ->and($account->refresh()->balance_cents)->toBe(7_500)
        ->and($account->ledgerEntries()->count())->toBe(1);
});

it('records a withdrawal and updates the balance', function () {
    $account = Account::factory()->create(['balance_cents' => 10_000]);

    $this->postJson("/api/v1/accounts/{$account->id}/withdrawals", [
        'amount_cents' => 4_000,
    ])->assertCreated()
        ->assertJsonPath('data.type', 'withdrawal')
        ->assertJsonPath('data.amount_cents', -4_000)
        ->assertJsonPath('data.balance_after_cents', 6_000);

    expect($account->refresh()->balance_cents)->toBe(6_000);
});

it('returns 409 when a withdrawal exceeds the available limit', function () {
    $account = Account::factory()->create([
        'balance_cents' => 1_000,
        'credit_limit_cents' => 2_000,
    ]);

    $this->postJson("/api/v1/accounts/{$account->id}/withdrawals", [
        'amount_cents' => 5_000,
    ])->assertStatus(409)
        ->assertJsonPath('message', 'Insufficient funds: requested 50.00, but only 30.00 is available.');

    expect($account->refresh()->balance_cents)->toBe(1_000)
        ->and($account->ledgerEntries()->count())->toBe(0);
});

it('allows a withdrawal that uses the credit limit', function () {
    $account = Account::factory()->create([
        'balance_cents' => 0,
        'credit_limit_cents' => 10_000,
    ]);

    $this->postJson("/api/v1/accounts/{$account->id}/withdrawals", [
        'amount_cents' => 5_000,
    ])->assertCreated();

    expect($account->refresh()->balance_cents)->toBe(-5_000)
        ->and($account->availableLimitCents())->toBe(5_000);
});

it('returns 409 when the account is frozen', function () {
    $account = Account::factory()->frozen()->create();

    $this->postJson("/api/v1/accounts/{$account->id}/deposits", [
        'amount_cents' => 1_000,
    ])->assertStatus(409);

    expect($account->refresh()->balance_cents)->toBe(0);
});

it('rejects a non-positive amount with 422', function () {
    $account = Account::factory()->create();

    $this->postJson("/api/v1/accounts/{$account->id}/deposits", [
        'amount_cents' => 0,
    ])->assertUnprocessable()
        ->assertJsonValidationErrors('amount_cents');
});
