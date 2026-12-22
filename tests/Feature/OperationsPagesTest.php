<?php

use App\Models\Account;
use App\Models\CreditRequest;
use App\Models\Customer;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

it('redirects guests from the operations pages', function (string $routeName) {
    $this->get(route($routeName))->assertRedirect(route('login'));
})->with(['accounts.index', 'credit-requests.index']);

it('renders the accounts index with paginated accounts', function () {
    $this->actingAs(User::factory()->create());
    Account::factory()->count(2)->create();

    $this->get(route('accounts.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('accounts/index')
            ->has('accounts.data', 2)
            ->has('accounts.meta.links'));
});

it('renders an account page with its statement', function () {
    $this->actingAs(User::factory()->create());
    $account = Account::factory()->create();

    $this->get(route('accounts.show', $account))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('accounts/show')
            ->where('account.number', $account->number)
            ->has('entries.data'));
});

it('records a deposit from the dashboard form', function () {
    $this->actingAs(User::factory()->create());
    $account = Account::factory()->create(['balance_cents' => 0]);

    $this->post(route('accounts.deposits.store', $account), [
        'amount_cents' => 12_500,
        'description' => 'Form deposit',
    ])->assertRedirect(route('accounts.show', $account));

    expect($account->refresh()->balance_cents)->toBe(12_500);
});

it('returns a validation error when a withdrawal exceeds the available limit', function () {
    $this->actingAs(User::factory()->create());
    $account = Account::factory()->create([
        'balance_cents' => 1_000,
        'credit_limit_cents' => 0,
    ]);

    $this->from(route('accounts.show', $account))
        ->post(route('accounts.withdrawals.store', $account), [
            'amount_cents' => 5_000,
        ])
        ->assertRedirect(route('accounts.show', $account))
        ->assertSessionHasErrors('amount_cents');

    expect($account->refresh()->balance_cents)->toBe(1_000);
});

it('renders the credit requests page', function () {
    $this->actingAs(User::factory()->admin()->create());
    $customer = Customer::factory()->create();
    CreditRequest::factory()->for($customer)->create();

    $this->get(route('credit-requests.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('credit-requests/index')
            ->where('canDecide', true)
            ->has('creditRequests.data', 1)
            ->has('customers', 1));
});

it('forbids an analyst from deciding through the web form', function () {
    $this->actingAs(User::factory()->create());
    $creditRequest = CreditRequest::factory()->create();

    $this->post(route('credit-requests.decide', $creditRequest), [
        'decision' => 'approve',
    ])->assertForbidden();

    expect($creditRequest->refresh()->status->value)->toBe('pending');
});

it('allows an admin to reject through the web form', function () {
    $this->actingAs(User::factory()->admin()->create());
    $creditRequest = CreditRequest::factory()->create();

    $this->post(route('credit-requests.decide', $creditRequest), [
        'decision' => 'reject',
        'reason' => 'Manual review',
    ])->assertRedirect(route('credit-requests.index'));

    expect($creditRequest->refresh()->status->value)->toBe('rejected')
        ->and($creditRequest->reason)->toBe('Manual review');
});
