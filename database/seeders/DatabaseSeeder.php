<?php

namespace Database\Seeders;

use App\Actions\Accounts\OpenAccount;
use App\Actions\Accounts\RecordDeposit;
use App\Actions\Accounts\RecordWithdrawal;
use App\Actions\Accounts\TransferFunds;
use App\Actions\CreditRequests\SubmitCreditRequest;
use App\Models\CreditRequest;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function __construct(
        private OpenAccount $openAccount,
        private RecordDeposit $recordDeposit,
        private RecordWithdrawal $recordWithdrawal,
        private TransferFunds $transferFunds,
        private SubmitCreditRequest $submitCreditRequest,
    ) {}

    /**
     * Seed the application's database with a demo dataset.
     */
    public function run(): void
    {
        User::factory()->admin()->create([
            'name' => 'Admin User',
            'email' => 'admin@ledger.test',
            'password' => 'password',
        ]);

        User::factory()->create([
            'name' => 'Analyst User',
            'email' => 'analyst@ledger.test',
            'password' => 'password',
        ]);

        $customers = Customer::factory()->count(6)->create();

        $accounts = $customers->map(function (Customer $customer, int $index) {
            $account = $this->openAccount->handle($customer, [
                'credit_limit_cents' => 150_000 + ($index * 50_000),
                'initial_deposit_cents' => 100_000 + ($index * 25_000),
            ]);

            $this->recordDeposit->handle($account, 45_000 + ($index * 10_000), 'Payroll deposit');
            $this->recordWithdrawal->handle($account, 20_000 + ($index * 5_000), 'Card purchase');

            return $account;
        });

        $this->transferFunds->handle(
            $accounts[0],
            $accounts[1],
            25_000,
            'Transfer between customers',
        );

        $this->submitCreditRequest->handle($customers[0], 60_000, 6);
        $this->submitCreditRequest->handle($customers[1], 9_000_000, 24);

        CreditRequest::factory()->for($customers[2])->create([
            'amount_cents' => 75_000,
            'installments' => 6,
        ]);

        CreditRequest::factory()->for($customers[3])->approved()->create([
            'amount_cents' => 120_000,
            'installments' => 10,
        ]);

        CreditRequest::factory()->for($customers[4])->rejected()->create([
            'amount_cents' => 2_500_000,
            'installments' => 18,
        ]);
    }
}
