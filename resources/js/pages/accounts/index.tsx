import { Form, Head, Link } from '@inertiajs/react';
import { Search } from 'lucide-react';
import Pagination from '@/components/pagination';
import StatusBadge from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { formatMoney } from '@/lib/format';
import { dashboard } from '@/routes';
import { index, show } from '@/routes/accounts';
import type { Account, Paginated } from '@/types/domain';

export default function AccountsIndex({
    accounts,
    filters,
}: {
    accounts: Paginated<Account>;
    filters: { q: string };
}) {
    return (
        <>
            <Head title="Accounts" />

            <div className="flex h-full flex-1 flex-col gap-4 p-4">
                <Card>
                    <CardHeader className="flex flex-row flex-wrap items-center justify-between gap-4">
                        <CardTitle>Credit accounts</CardTitle>

                        <Form
                            action={index.url()}
                            method="get"
                            className="flex w-full max-w-sm items-center gap-2"
                        >
                            <Input
                                name="q"
                                defaultValue={filters.q}
                                placeholder="Search customer name, email or document"
                            />
                            <Button type="submit" variant="outline" size="icon">
                                <Search className="size-4" />
                            </Button>
                        </Form>
                    </CardHeader>
                    <CardContent className="space-y-4">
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
                                        <th className="py-2 pr-4 text-right font-medium">
                                            Available limit
                                        </th>
                                        <th className="py-2 pr-4 text-right font-medium">
                                            Credit limit
                                        </th>
                                        <th className="py-2 text-right font-medium">
                                            Status
                                        </th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {accounts.data.map((account) => (
                                        <tr
                                            key={account.id}
                                            className="border-b last:border-0"
                                        >
                                            <td className="py-2 pr-4 font-mono text-xs">
                                                <Link
                                                    href={show(account.id)}
                                                    className="hover:underline"
                                                >
                                                    {account.number}
                                                </Link>
                                            </td>
                                            <td className="py-2 pr-4">
                                                <div className="font-medium">
                                                    {account.customer?.name ??
                                                        '—'}
                                                </div>
                                                <div className="text-xs text-muted-foreground">
                                                    {account.customer?.email}
                                                </div>
                                            </td>
                                            <td className="py-2 pr-4 text-right font-medium whitespace-nowrap">
                                                {formatMoney(
                                                    account.balance_cents,
                                                )}
                                            </td>
                                            <td className="py-2 pr-4 text-right whitespace-nowrap">
                                                {formatMoney(
                                                    account.available_limit_cents,
                                                )}
                                            </td>
                                            <td className="py-2 pr-4 text-right whitespace-nowrap text-muted-foreground">
                                                {formatMoney(
                                                    account.credit_limit_cents,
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

                        <div className="flex flex-wrap items-center justify-between gap-2">
                            <p className="text-xs text-muted-foreground">
                                Showing {accounts.meta.from ?? 0}–
                                {accounts.meta.to ?? 0} of {accounts.meta.total}
                            </p>
                            <Pagination links={accounts.meta.links} />
                        </div>
                    </CardContent>
                </Card>
            </div>
        </>
    );
}

AccountsIndex.layout = {
    breadcrumbs: [
        {
            title: 'Dashboard',
            href: dashboard(),
        },
        {
            title: 'Accounts',
            href: index(),
        },
    ],
};
