<?php

use App\Models\Account;
use App\Models\Customer;
use App\Models\User;

beforeEach(function () {
    $this->actingAs(User::factory()->create(), 'sanctum');
});

it('creates a customer and persists it', function () {
    $response = $this->postJson('/api/v1/customers', [
        'name' => 'Ada Lovelace',
        'document' => '123.456.789-00',
        'email' => 'ada@example.com',
    ]);

    $response->assertCreated()
        ->assertJsonPath('data.name', 'Ada Lovelace')
        ->assertJsonPath('data.status', 'active');

    $this->assertDatabaseHas('customers', [
        'email' => 'ada@example.com',
        'document' => '123.456.789-00',
    ]);
});

it('rejects a duplicated document and email with 422', function () {
    Customer::factory()->create([
        'document' => '123.456.789-00',
        'email' => 'ada@example.com',
    ]);

    $this->postJson('/api/v1/customers', [
        'name' => 'Ada Lovelace',
        'document' => '123.456.789-00',
        'email' => 'ada@example.com',
    ])->assertUnprocessable()
        ->assertJsonValidationErrors(['document', 'email']);
});

it('lists customers filtered by search term', function () {
    Customer::factory()->create(['name' => 'Grace Hopper']);
    Customer::factory()->create(['name' => 'Alan Turing']);

    $this->getJson('/api/v1/customers?q=Grace')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.name', 'Grace Hopper');
});

it('shows a customer with its accounts', function () {
    $customer = Customer::factory()->create();
    Account::factory()->for($customer)->count(2)->create();

    $this->getJson("/api/v1/customers/{$customer->id}")
        ->assertOk()
        ->assertJsonCount(2, 'data.accounts');
});
