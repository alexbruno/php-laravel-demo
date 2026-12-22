import { Head, Link } from '@inertiajs/react';
import {
    ArrowDownLeft,
    ArrowUpRight,
    CreditCard,
    Landmark,
    Users,
    Wallet,
} from 'lucide-react';
import StatusBadge from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { formatDate, formatMoney } from '@/lib/format';
import { dashboard } from '@/routes';
import { index as accountsIndex, show as accountShow } from '@/routes/accounts';
import { index as creditRequestsIndex } from '@/routes/credit-requests';
import type { Account, CreditRequest, LedgerEntry } from '@/types/domain';

type Metrics = {
    total_balance_cents: number;
    total_credit_limit_cents: number;
    accounts_count: number;
    customers_count: number;
    pending_credit_requests: number;
};

export default function Dashboard({
    metrics,
    accounts,
    recentEntries,
    creditRequests,
}: {
    metrics: Metrics;
    accounts: Account[];
    recentEntries: LedgerEntry[];
    creditRequests: CreditRequest[];
}) {
    const cards = [
        {
            title: 'Total balance',
            value: formatMoney(metrics.total_balance_cents),
            description: `${metrics.accounts_count} accounts`,
            icon: Wallet,
        },
        {
            title: 'Approved credit limit',
            value: formatMoney(metrics.total_credit_limit_cents),
            description: 'Across all accounts',
            icon: CreditCard,
        },
        {
            title: 'Customers',
            value: String(metrics.customers_count),
            description: 'Registered in the platform',
            icon: Users,
        },
        {
            title: 'Pending credit requests',
            value: String(metrics.pending_credit_requests),
            description: 'Awaiting analysis or decision',
            icon: Landmark,
        },
    ];

    return (
        <>
            <Head title="Dashboard" />

            <div className="flex h-full flex-1 flex-col gap-4 p-4">
                <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
                    {cards.map((card) => (
                        <Card key={card.title}>
                            <CardHeader className="flex flex-row items-center justify-between space-y-0 pb-2">
                                <CardTitle className="text-sm font-medium text-muted-foreground">
                                    {card.title}
                                </CardTitle>
                                <card.icon className="size-4 text-muted-foreground" />
                            </CardHeader>
                            <CardContent>
                                <div className="text-2xl font-semibold tracking-tight">
                                    {card.value}
                                </div>
                                <p className="text-xs text-muted-foreground">
                                    {card.description}
                                </p>
                            </CardContent>
                        </Card>
                    ))}
                </div>

                <div className="grid gap-4 xl:grid-cols-5">
                    <Card className="xl:col-span-3">
                        <CardHeader className="flex flex-row items-center justify-between">
                            <div>
                                <CardTitle>Top accounts</CardTitle>
                                <CardDescription>
                                    Highest balances in the platform
                                </CardDescription>
                            </div>
                            <Button variant="outline" size="sm" asChild>
                                <Link href={accountsIndex()}>View all</Link>
                            </Button>
                        </CardHeader>
                        <CardContent>
                            <div className="overflow-x-auto">
                                <table className="w-full text-sm">
                                    <thead>
                                        <tr className="border-b text-left text-muted-foreground">
                                            <th className="py-2 pr-4 font-medium">
                                                Account
                                            </th>
                                            <th className="py-2 pr-4 font-medium">
                                                Customer
                                            </th>
                                            <th className="py-2 pr-4 text-right font-medium">
                                                Balance
                                            </th>
                                            <th className="py-2 text-right font-medium">
                                                Status
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {accounts.map((account) => (
                                            <tr
                                                key={account.id}
                                                className="border-b last:border-0"
                                            >
                                                <td className="py-2 pr-4 font-mono text-xs">
                                                    <Link
                                                        href={accountShow(
                                                            account.id,
                                                        )}
                                                        className="hover:underline"
                                                    >
                                                        {account.number}
                                                    </Link>
                                                </td>
                                                <td className="py-2 pr-4">
                                                    {account.customer?.name ??
                                                        '—'}
                                                </td>
                                                <td className="py-2 pr-4 text-right font-medium">
                                                    {formatMoney(
                                                        account.balance_cents,
                                                    )}
                                                </td>
                                                <td className="py-2 text-right">
                                                    <StatusBadge
                                                        status={account.status}
                                                    />
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        </CardContent>
                    </Card>

                    <Card className="xl:col-span-2">
                        <CardHeader className="flex flex-row items-center justify-between">
                            <div>
                                <CardTitle>Credit requests</CardTitle>
                                <CardDescription>
                                    Latest submissions
                                </CardDescription>
                            </div>
                            <Button variant="outline" size="sm" asChild>
                                <Link href={creditRequestsIndex()}>Manage</Link>
                            </Button>
                        </CardHeader>
                        <CardContent className="space-y-3">
                            {creditRequests.length === 0 && (
                                <p className="text-sm text-muted-foreground">
                                    No credit requests yet.
                                </p>
                            )}
                            {creditRequests.map((request) => (
                                <div
                                    key={request.id}
                                    className="flex items-center justify-between gap-3 rounded-lg border p-3"
                                >
                                    <div className="min-w-0">
                                        <p className="truncate text-sm font-medium">
                                            {request.customer?.name ?? '—'}
                                        </p>
                                        <p className="text-xs text-muted-foreground">
                                            {formatMoney(request.amount_cents)}{' '}
                                            · {request.installments}x
                                        </p>
                                    </div>
                                    <StatusBadge status={request.status} />
                                </div>
                            ))}
                        </CardContent>
                    </Card>
                </div>

                <Card>
                    <CardHeader>
                        <CardTitle>Recent ledger activity</CardTitle>
                        <CardDescription>
                            Latest deposits, withdrawals and transfers
                        </CardDescription>
                    </CardHeader>
                    <CardContent>
                        <div className="overflow-x-auto">
                            <table className="w-full text-sm">
                                <thead>
                                    <tr className="border-b text-left text-muted-foreground">
                                        <th className="py-2 pr-4 font-medium">
                                            Date
                                        </th>
                                        <th className="py-2 pr-4 font-medium">
                                            Account
                                        </th>
                                        <th className="py-2 pr-4 font-medium">
                                            Description
                                        </th>
                                        <th className="py-2 pr-4 font-medium">
                                            Type
                                        </th>
                                        <th className="py-2 text-right font-medium">
                                            Amount
                                        </th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {recentEntries.map((entry) => (
                                        <tr
                                            key={entry.id}
                                            className="border-b last:border-0"
                                        >
                                            <td className="py-2 pr-4 whitespace-nowrap text-muted-foreground">
                                                {formatDate(entry.created_at)}
                                            </td>
                                            <td className="py-2 pr-4 font-mono text-xs">
                                                {entry.account?.number ?? '—'}
                                            </td>
                                            <td className="py-2 pr-4">
                                                {entry.description ?? '—'}
                                            </td>
                                            <td className="py-2 pr-4">
                                                <span className="inline-flex items-center gap-1">
                                                    {entry.direction ===
                                                    'credit' ? (
                                                        <ArrowDownLeft className="size-3.5 text-emerald-600" />
                                                    ) : (
                                                        <ArrowUpRight className="size-3.5 text-red-600" />
                                                    )}
                                                    {entry.type_label}
                                                </span>
                                            </td>
                                            <td
                                                className={
                                                    entry.direction === 'credit'
                                                        ? 'py-2 text-right font-medium whitespace-nowrap text-emerald-600'
                                                        : 'py-2 text-right font-medium whitespace-nowrap text-red-600'
                                                }
                                            >
                                                {formatMoney(
                                                    entry.amount_cents,
                                                )}
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    </CardContent>
                </Card>
            </div>
        </>
    );
}

Dashboard.layout = {
    breadcrumbs: [
        {
            title: 'Dashboard',
            href: dashboard(),
        },
    ],
};
