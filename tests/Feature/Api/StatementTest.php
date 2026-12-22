<?php

use App\Actions\Accounts\RecordDeposit;
use App\Actions\Accounts\RecordWithdrawal;
use App\Models\Account;
use App\Models\User;

beforeEach(function () {
    $this->actingAs(User::factory()->create(), 'sanctum');
});

it('returns the statement with a period summary', function () {
    $account = Account::factory()->create(['balance_cents' => 0]);

    app(RecordDeposit::class)->handle($account, 10_000, 'First');
    app(RecordWithdrawal::class)->handle($account, 3_000, 'Second');

    $response = $this->getJson("/api/v1/accounts/{$account->id}/statement");

    $response->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.description', 'Second')
        ->assertJsonPath('data.1.description', 'First')
        ->assertJsonPath('summary.credits_cents', 10_000)
        ->assertJsonPath('summary.debits_cents', -3_000)
        ->assertJsonPath('summary.net_cents', 7_000);
});

it('filters statement entries by date range', function () {
    $account = Account::factory()->create(['balance_cents' => 0]);
    $deposit = app(RecordDeposit::class);

    $old = $deposit->handle($account, 1_000, 'Old entry');
    $old->forceFill(['created_at' => now()->subDays(10)])->save();

    $deposit->handle($account, 2_000, 'Recent entry');

    $this->getJson("/api/v1/accounts/{$account->id}/statement?from=".now()->subDays(2)->toDateString())
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.description', 'Recent entry')
        ->assertJsonPath('summary.credits_cents', 2_000);
});

it('rejects an invalid date range with 422', function () {
    $account = Account::factory()->create();

    $this->getJson("/api/v1/accounts/{$account->id}/statement?from=2026-01-10&to=2026-01-01")
        ->assertUnprocessable()
        ->assertJsonValidationErrors('to');
});

it('caps per_page at 100', function () {
    $account = Account::factory()->create();

    $this->getJson("/api/v1/accounts/{$account->id}/statement?per_page=500")
        ->assertOk()
        ->assertJsonPath('meta.per_page', 100);
});
