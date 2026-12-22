<?php

use App\Models\Account;
use App\Models\Customer;
use App\Models\User;

beforeEach(function () {
    $this->actingAs(User::factory()->create(), 'sanctum');
});

it('opens an account with an initial deposit recorded in the ledger', function () {
    $customer = Customer::factory()->create();

    $response = $this->postJson('/api/v1/accounts', [
        'customer_id' => $customer->id,
        'credit_limit_cents' => 200_000,
        'initial_deposit_cents' => 50_000,
    ]);

    $response->assertCreated()
        ->assertJsonPath('data.balance_cents', 50_000)
        ->assertJsonPath('data.balance', '500.00')
        ->assertJsonPath('data.credit_limit_cents', 200_000)
        ->assertJsonPath('data.available_limit_cents', 250_000)
        ->assertJsonPath('data.customer.id', $customer->id);

    $account = Account::query()->findOrFail($response->json('data.id'));

    expect($account->ledgerEntries()->count())->toBe(1)
        ->and($account->ledgerEntries()->first()->description)->toBe('Initial deposit');
});

it('opens an account without creating ledger entries when there is no initial deposit', function () {
    $customer = Customer::factory()->create();

    $response = $this->postJson('/api/v1/accounts', [
        'customer_id' => $customer->id,
    ]);

    $response->assertCreated()
        ->assertJsonPath('data.balance_cents', 0);

    expect(Account::query()->findOrFail($response->json('data.id'))->ledgerEntries()->count())->toBe(0);
});

it('rejects an account for an unknown customer with 422', function () {
    $this->postJson('/api/v1/accounts', [
        'customer_id' => 999_999,
    ])->assertUnprocessable()
        ->assertJsonValidationErrors('customer_id');
});

it('rejects a negative credit limit with 422', function () {
    $customer = Customer::factory()->create();

    $this->postJson('/api/v1/accounts', [
        'customer_id' => $customer->id,
        'credit_limit_cents' => -1,
    ])->assertUnprocessable()
        ->assertJsonValidationErrors('credit_limit_cents');
});

it('lists accounts filtered by customer', function () {
    $customer = Customer::factory()->create();
    Account::factory()->for($customer)->create();
    Account::factory()->create();

    $this->getJson("/api/v1/accounts?customer_id={$customer->id}")
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.customer.id', $customer->id);
});

it('shows a single account', function () {
    $account = Account::factory()->create();

    $this->getJson("/api/v1/accounts/{$account->id}")
        ->assertOk()
        ->assertJsonPath('data.number', $account->number);
});
