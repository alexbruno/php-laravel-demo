<?php

use App\Actions\CreditRequests\DecideCreditRequest;
use App\Enums\CreditRequestStatus;
use App\Exceptions\CreditRequestAlreadyDecidedException;
use App\Jobs\EvaluateCreditRequest;
use App\Models\Account;
use App\Models\CreditRequest;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Queue;

it('queues an analysis job when a credit request is submitted', function () {
    Queue::fake();
    $this->actingAs(User::factory()->create(), 'sanctum');
    $customer = Customer::factory()->create();

    $response = $this->postJson('/api/v1/credit-requests', [
        'customer_id' => $customer->id,
        'amount_cents' => 50_000,
        'installments' => 6,
    ]);

    $response->assertStatus(202)
        ->assertJsonPath('data.status', 'pending')
        ->assertJsonPath('data.customer.id', $customer->id);

    Queue::assertPushed(EvaluateCreditRequest::class, 1);
});

it('approves a request within the available limit and increases the credit limit', function () {
    $customer = Customer::factory()->create();
    $account = Account::factory()->for($customer)->create([
        'balance_cents' => 0,
        'credit_limit_cents' => 100_000,
    ]);
    $creditRequest = CreditRequest::factory()->for($customer)->create([
        'amount_cents' => 40_000,
        'installments' => 6,
    ]);

    EvaluateCreditRequest::dispatchSync($creditRequest);

    expect($creditRequest->refresh()->status)->toBe(CreditRequestStatus::Approved)
        ->and($creditRequest->reason)->toBe('Approved by automated analysis.')
        ->and($creditRequest->decided_at)->not->toBeNull()
        ->and($account->refresh()->credit_limit_cents)->toBe(140_000);
});

it('rejects a request above the available limit without changing the credit limit', function () {
    $customer = Customer::factory()->create();
    $account = Account::factory()->for($customer)->create([
        'balance_cents' => 0,
        'credit_limit_cents' => 10_000,
    ]);
    $creditRequest = CreditRequest::factory()->for($customer)->create([
        'amount_cents' => 50_000,
        'installments' => 6,
    ]);

    EvaluateCreditRequest::dispatchSync($creditRequest);

    expect($creditRequest->refresh()->status)->toBe(CreditRequestStatus::Rejected)
        ->and($creditRequest->reason)->toBe('Requested amount exceeds the available credit limit.')
        ->and($account->refresh()->credit_limit_cents)->toBe(10_000);
});

it('rejects a request with more than twelve installments', function () {
    $customer = Customer::factory()->create();
    Account::factory()->for($customer)->create(['credit_limit_cents' => 1_000_000]);
    $creditRequest = CreditRequest::factory()->for($customer)->create([
        'amount_cents' => 10_000,
        'installments' => 24,
    ]);

    EvaluateCreditRequest::dispatchSync($creditRequest);

    expect($creditRequest->refresh()->status)->toBe(CreditRequestStatus::Rejected)
        ->and($creditRequest->reason)->toBe('Maximum of 12 installments exceeded.');
});

it('rejects a request from a blocked customer', function () {
    $customer = Customer::factory()->blocked()->create();
    Account::factory()->for($customer)->create(['credit_limit_cents' => 1_000_000]);
    $creditRequest = CreditRequest::factory()->for($customer)->create([
        'amount_cents' => 10_000,
        'installments' => 6,
    ]);

    EvaluateCreditRequest::dispatchSync($creditRequest);

    expect($creditRequest->refresh()->status)->toBe(CreditRequestStatus::Rejected)
        ->and($creditRequest->reason)->toBe('Customer is blocked.');
});

it('allows only admins to decide on pending credit requests', function () {
    $admin = User::factory()->admin()->create();
    $analyst = User::factory()->create();
    $pending = CreditRequest::factory()->create();
    $decided = CreditRequest::factory()->approved()->create();

    expect(Gate::forUser($admin)->allows('decide', $pending))->toBeTrue()
        ->and(Gate::forUser($analyst)->allows('decide', $pending))->toBeFalse()
        ->and(Gate::forUser($admin)->allows('decide', $decided))->toBeFalse();
});

it('forbids an analyst from deciding with 403', function () {
    $this->actingAs(User::factory()->create(), 'sanctum');
    $creditRequest = CreditRequest::factory()->create();

    $this->postJson("/api/v1/credit-requests/{$creditRequest->id}/decision", [
        'decision' => 'approve',
    ])->assertForbidden();

    expect($creditRequest->refresh()->status)->toBe(CreditRequestStatus::Pending);
});

it('allows an admin to approve a pending request', function () {
    $this->actingAs(User::factory()->admin()->create(), 'sanctum');
    $customer = Customer::factory()->create();
    $account = Account::factory()->for($customer)->create(['credit_limit_cents' => 10_000]);
    $creditRequest = CreditRequest::factory()->for($customer)->create([
        'amount_cents' => 25_000,
        'installments' => 6,
    ]);

    $this->postJson("/api/v1/credit-requests/{$creditRequest->id}/decision", [
        'decision' => 'approve',
    ])->assertOk()
        ->assertJsonPath('data.status', 'approved');

    expect($account->refresh()->credit_limit_cents)->toBe(35_000);
});

it('requires a reason to reject a credit request', function () {
    $this->actingAs(User::factory()->admin()->create(), 'sanctum');
    $creditRequest = CreditRequest::factory()->create();

    $this->postJson("/api/v1/credit-requests/{$creditRequest->id}/decision", [
        'decision' => 'reject',
    ])->assertUnprocessable()
        ->assertJsonValidationErrors('reason');
});

it('forbids deciding an already decided request with 403', function () {
    $this->actingAs(User::factory()->admin()->create(), 'sanctum');
    $creditRequest = CreditRequest::factory()->approved()->create();

    $this->postJson("/api/v1/credit-requests/{$creditRequest->id}/decision", [
        'decision' => 'reject',
        'reason' => 'Late rejection',
    ])->assertForbidden();

    expect($creditRequest->refresh()->status)->toBe(CreditRequestStatus::Approved);
});

it('refuses to decide an already decided request at the action level', function () {
    $creditRequest = CreditRequest::factory()->approved()->create();

    expect(fn () => app(DecideCreditRequest::class)->handle(
        $creditRequest,
        CreditRequestStatus::Rejected,
        'Late rejection',
    ))->toThrow(CreditRequestAlreadyDecidedException::class);
});
