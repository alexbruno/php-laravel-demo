import { Head, Link, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import InputError from '@/components/input-error';
import Pagination from '@/components/pagination';
import StatusBadge from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { formatDate, formatMoney, reaisToCents } from '@/lib/format';
import { dashboard } from '@/routes';
import { index } from '@/routes/accounts';
import { store as storeDeposit } from '@/routes/accounts/deposits';
import { store as storeWithdrawal } from '@/routes/accounts/withdrawals';
import type { Account, LedgerEntry, Paginated } from '@/types/domain';

export default function AccountsShow({
    account,
    entries,
}: {
    account: Account;
    entries: Paginated<LedgerEntry>;
}) {
    const depositForm = useForm<{
        amount: string;
        description: string;
        amount_cents?: number;
    }>({ amount: '', description: '' });
    const withdrawalForm = useForm<{
        amount: string;
        description: string;
        amount_cents?: number;
    }>({ amount: '', description: '' });

    function submitDeposit(event: FormEvent): void {
        event.preventDefault();

        depositForm.transform((data) => ({
            amount_cents: reaisToCents(data.amount),
            description: data.description,
        }));
        depositForm.post(storeDeposit(account.id).url, {
            preserveScroll: true,
            onSuccess: () => depositForm.reset(),
        });
    }

    function submitWithdrawal(event: FormEvent): void {
        event.preventDefault();

        withdrawalForm.transform((data) => ({
            amount_cents: reaisToCents(data.amount),
            description: data.description,
        }));
        withdrawalForm.post(storeWithdrawal(account.id).url, {
            preserveScroll: true,
            onSuccess: () => withdrawalForm.reset(),
        });
    }

    return (
        <>
            <Head title={`Account ${account.number}`} />

            <div className="flex h-full flex-1 flex-col gap-4 p-4">
                <Card>
                    <CardHeader className="flex flex-row flex-wrap items-start justify-between gap-4">
                        <div>
                            <CardTitle className="font-mono text-lg">
                                {account.number}
                            </CardTitle>
                            <CardDescription>
                                {account.customer?.name ?? '—'} ·{' '}
                                {account.customer?.email ?? '—'}
                            </CardDescription>
                        </div>
                        <StatusBadge status={account.status} />
                    </CardHeader>
                    <CardContent className="grid gap-4 sm:grid-cols-3">
                        <div className="rounded-lg border p-4">
                            <p className="text-xs text-muted-foreground">
                                Balance
                            </p>
                            <p className="text-2xl font-semibold tracking-tight">
                                {formatMoney(account.balance_cents)}
                            </p>
                        </div>
                        <div className="rounded-lg border p-4">
                            <p className="text-xs text-muted-foreground">
                                Credit limit
                            </p>
                            <p className="text-2xl font-semibold tracking-tight">
                                {formatMoney(account.credit_limit_cents)}
                            </p>
                        </div>
                        <div className="rounded-lg border p-4">
                            <p className="text-xs text-muted-foreground">
                                Available to withdraw
                            </p>
                            <p className="text-2xl font-semibold tracking-tight">
                                {formatMoney(account.available_limit_cents)}
                            </p>
                        </div>
                    </CardContent>
                </Card>

                <div className="grid gap-4 lg:grid-cols-2">
                    <Card>
                        <CardHeader>
                            <CardTitle>Record deposit</CardTitle>
                            <CardDescription>
                                Uses the same domain action as the API
                            </CardDescription>
                        </CardHeader>
                        <CardContent>
                            <form
                                onSubmit={submitDeposit}
                                className="space-y-4"
                            >
                                <div className="grid gap-2">
                                    <Label htmlFor="deposit-amount">
                                        Amount (BRL)
                                    </Label>
                                    <Input
                                        id="deposit-amount"
                                        type="number"
                                        step="0.01"
                                        min="0.01"
                                        placeholder="150.00"
                                        value={depositForm.data.amount}
                                        onChange={(event) =>
                                            depositForm.setData(
                                                'amount',
                                                event.target.value,
                                            )
                                        }
                                        required
                                    />
                                    <InputError
                                        message={
                                            depositForm.errors.amount_cents ??
                                            depositForm.errors.amount
                                        }
                                    />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="deposit-description">
                                        Description
                                    </Label>
                                    <Input
                                        id="deposit-description"
                                        placeholder="Payroll deposit"
                                        value={depositForm.data.description}
                                        onChange={(event) =>
                                            depositForm.setData(
                                                'description',
                                                event.target.value,
                                            )
                                        }
                                    />
                                    <InputError
                                        message={depositForm.errors.description}
                                    />
                                </div>
                                <Button
                                    type="submit"
                                    disabled={depositForm.processing}
                                >
                                    {depositForm.processing
                                        ? 'Recording...'
                                        : 'Record deposit'}
                                </Button>
                            </form>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader>
                            <CardTitle>Record withdrawal</CardTitle>
                            <CardDescription>
                                Blocked when it exceeds the available limit
                            </CardDescription>
                        </CardHeader>
                        <CardContent>
                            <form
                                onSubmit={submitWithdrawal}
                                className="space-y-4"
                            >
                                <div className="grid gap-2">
                                    <Label htmlFor="withdrawal-amount">
                                        Amount (BRL)
                                    </Label>
                                    <Input
                                        id="withdrawal-amount"
                                        type="number"
                                        step="0.01"
                                        min="0.01"
                                        placeholder="50.00"
                                        value={withdrawalForm.data.amount}
                                        onChange={(event) =>
                                            withdrawalForm.setData(
                                                'amount',
                                                event.target.value,
                                            )
                                        }
                                        required
                                    />
                                    <InputError
                                        message={
                                            withdrawalForm.errors
                                                .amount_cents ??
                                            withdrawalForm.errors.amount
                                        }
                                    />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="withdrawal-description">
                                        Description
                                    </Label>
                                    <Input
                                        id="withdrawal-description"
                                        placeholder="Card purchase"
                                        value={withdrawalForm.data.description}
                                        onChange={(event) =>
                                            withdrawalForm.setData(
                                                'description',
                                                event.target.value,
                                            )
                                        }
                                    />
                                    <InputError
                                        message={
                                            withdrawalForm.errors.description
                                        }
                                    />
                                </div>
                                <Button
                                    type="submit"
                                    variant="outline"
                                    disabled={withdrawalForm.processing}
                                >
                                    {withdrawalForm.processing
                                        ? 'Recording...'
                                        : 'Record withdrawal'}
                                </Button>
                            </form>
                        </CardContent>
                    </Card>
                </div>

                <Card>
                    <CardHeader>
                        <CardTitle>Statement</CardTitle>
                        <CardDescription>
                            Immutable ledger entries, newest first
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="space-y-4">
                        <div className="overflow-x-auto">
                            <table className="w-full text-sm">
                                <thead>
                                    <tr className="border-b text-left text-muted-foreground">
                                        <th className="py-2 pr-4 font-medium">
                                            Date
                                        </th>
                                        <th className="py-2 pr-4 font-medium">
                                            Type
                                        </th>
                                        <th className="py-2 pr-4 font-medium">
                                            Description
                                        </th>
                                        <th className="py-2 pr-4 text-right font-medium">
                                            Amount
                                        </th>
                                        <th className="py-2 text-right font-medium">
                                            Balance after
                                        </th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {entries.data.map((entry) => (
                                        <tr
                                            key={entry.id}
                                            className="border-b last:border-0"
                                        >
                                            <td className="py-2 pr-4 whitespace-nowrap text-muted-foreground">
                                                {formatDate(entry.created_at)}
                                            </td>
                                            <td className="py-2 pr-4">
                                                {entry.type_label}
                                            </td>
                                            <td className="py-2 pr-4">
                                                {entry.description ?? '—'}
                                            </td>
                                            <td
                                                className={
                                                    entry.direction === 'credit'
                                                        ? 'py-2 pr-4 text-right font-medium whitespace-nowrap text-emerald-600'
                                                        : 'py-2 pr-4 text-right font-medium whitespace-nowrap text-red-600'
                                                }
                                            >
                                                {formatMoney(
                                                    entry.amount_cents,
                                                )}
                                            </td>
                                            <td className="py-2 text-right whitespace-nowrap">
                                                {formatMoney(
                                                    entry.balance_after_cents,
                                                )}
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>

                        <div className="flex flex-wrap items-center justify-between gap-2">
                            <p className="text-xs text-muted-foreground">
                                Showing {entries.meta.from ?? 0}–
                                {entries.meta.to ?? 0} of {entries.meta.total}
                            </p>
                            <Pagination links={entries.meta.links} />
                        </div>
                    </CardContent>
                </Card>

                <div>
                    <Button variant="outline" asChild>
                        <Link href={index()}>Back to accounts</Link>
                    </Button>
                </div>
            </div>
        </>
    );
}

AccountsShow.layout = {
    breadcrumbs: [
        {
            title: 'Dashboard',
            href: dashboard(),
        },
        {
            title: 'Accounts',
            href: index(),
        },
        {
            title: 'Account details',
            href: index(),
        },
    ],
};
