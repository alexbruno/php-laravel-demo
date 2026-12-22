import { Head, router, useForm } from '@inertiajs/react';
import { useState } from 'react';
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
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { formatDate, formatMoney, reaisToCents } from '@/lib/format';
import { dashboard } from '@/routes';
import { decide, index } from '@/routes/credit-requests';
import type { CreditRequest, Paginated } from '@/types/domain';

function DecideActions({ creditRequest }: { creditRequest: CreditRequest }) {
    const [rejecting, setRejecting] = useState(false);
    const [approving, setApproving] = useState(false);
    const rejectForm = useForm({ decision: 'reject', reason: '' });

    function approve(): void {
        setApproving(true);

        router.post(
            decide(creditRequest.id).url,
            { decision: 'approve' },
            {
                preserveScroll: true,
                onFinish: () => setApproving(false),
            },
        );
    }

    function reject(event: FormEvent): void {
        event.preventDefault();

        rejectForm.post(decide(creditRequest.id).url, {
            preserveScroll: true,
            onSuccess: () => {
                setRejecting(false);
                rejectForm.reset();
            },
        });
    }

    return (
        <div className="flex flex-col items-end gap-2">
            <div className="flex gap-2">
                <Button size="sm" disabled={approving} onClick={approve}>
                    {approving ? 'Approving...' : 'Approve'}
                </Button>
                <Button
                    size="sm"
                    variant="outline"
                    onClick={() => setRejecting((current) => !current)}
                >
                    Reject
                </Button>
            </div>

            {rejecting && (
                <form
                    onSubmit={reject}
                    className="flex w-64 flex-col items-end gap-2"
                >
                    <Input
                        placeholder="Rejection reason"
                        value={rejectForm.data.reason}
                        onChange={(event) =>
                            rejectForm.setData('reason', event.target.value)
                        }
                        required
                    />
                    <InputError
                        message={
                            rejectForm.errors.reason ??
                            rejectForm.errors.decision
                        }
                    />
                    <Button
                        size="sm"
                        type="submit"
                        variant="destructive"
                        disabled={rejectForm.processing}
                    >
                        {rejectForm.processing
                            ? 'Rejecting...'
                            : 'Confirm rejection'}
                    </Button>
                </form>
            )}
        </div>
    );
}

export default function CreditRequestsIndex({
    creditRequests,
    customers,
    canDecide,
}: {
    creditRequests: Paginated<CreditRequest>;
    customers: { id: number; name: string }[];
    canDecide: boolean;
}) {
    const createForm = useForm<{
        customer_id: string;
        amount: string;
        installments: string;
        amount_cents?: number;
    }>({
        customer_id: '',
        amount: '',
        installments: '6',
    });

    function submit(event: FormEvent): void {
        event.preventDefault();

        createForm.transform((data) => ({
            customer_id: Number(data.customer_id),
            amount_cents: reaisToCents(data.amount),
            installments: Number(data.installments),
        }));
        createForm.post(index.url(), {
            preserveScroll: true,
            onSuccess: () => createForm.reset(),
        });
    }

    return (
        <>
            <Head title="Credit requests" />

            <div className="flex h-full flex-1 flex-col gap-4 p-4">
                <Card>
                    <CardHeader>
                        <CardTitle>New credit request</CardTitle>
                        <CardDescription>
                            Submitted requests are queued and evaluated by an
                            asynchronous job
                        </CardDescription>
                    </CardHeader>
                    <CardContent>
                        <form
                            onSubmit={submit}
                            className="grid gap-4 md:grid-cols-4"
                        >
                            <div className="grid gap-2 md:col-span-2">
                                <Label htmlFor="customer_id">Customer</Label>
                                <Select
                                    value={
                                        createForm.data.customer_id === ''
                                            ? undefined
                                            : createForm.data.customer_id
                                    }
                                    onValueChange={(value) =>
                                        createForm.setData('customer_id', value)
                                    }
                                >
                                    <SelectTrigger
                                        id="customer_id"
                                        className="w-full"
                                    >
                                        <SelectValue placeholder="Select a customer" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {customers.map((customer) => (
                                            <SelectItem
                                                key={customer.id}
                                                value={String(customer.id)}
                                            >
                                                {customer.name}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                                <InputError
                                    message={createForm.errors.customer_id}
                                />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="amount">Amount (BRL)</Label>
                                <Input
                                    id="amount"
                                    type="number"
                                    step="0.01"
                                    min="1"
                                    placeholder="5000.00"
                                    value={createForm.data.amount}
                                    onChange={(event) =>
                                        createForm.setData(
                                            'amount',
                                            event.target.value,
                                        )
                                    }
                                    required
                                />
                                <InputError
                                    message={
                                        createForm.errors.amount_cents ??
                                        createForm.errors.amount
                                    }
                                />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="installments">
                                    Installments
                                </Label>
                                <Input
                                    id="installments"
                                    type="number"
                                    min="1"
                                    max="36"
                                    value={createForm.data.installments}
                                    onChange={(event) =>
                                        createForm.setData(
                                            'installments',
                                            event.target.value,
                                        )
                                    }
                                    required
                                />
                                <InputError
                                    message={createForm.errors.installments}
                                />
                            </div>

                            <div className="md:col-span-4">
                                <Button
                                    type="submit"
                                    disabled={createForm.processing}
                                >
                                    {createForm.processing
                                        ? 'Submitting...'
                                        : 'Submit request'}
                                </Button>
                            </div>
                        </form>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>Credit requests</CardTitle>
                        <CardDescription>
                            Approval is restricted to administrators
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="space-y-4">
                        <div className="overflow-x-auto">
                            <table className="w-full text-sm">
                                <thead>
                                    <tr className="border-b text-left text-muted-foreground">
                                        <th className="py-2 pr-4 font-medium">
                                            Customer
                                        </th>
                                        <th className="py-2 pr-4 text-right font-medium">
                                            Amount
                                        </th>
                                        <th className="py-2 pr-4 text-right font-medium">
                                            Installments
                                        </th>
                                        <th className="py-2 pr-4 font-medium">
                                            Status
                                        </th>
                                        <th className="py-2 pr-4 font-medium">
                                            Reason
                                        </th>
                                        <th className="py-2 pr-4 font-medium">
                                            Created
                                        </th>
                                        {canDecide && (
                                            <th className="py-2 text-right font-medium">
                                                Actions
                                            </th>
                                        )}
                                    </tr>
                                </thead>
                                <tbody>
                                    {creditRequests.data.map((request) => (
                                        <tr
                                            key={request.id}
                                            className="border-b align-top last:border-0"
                                        >
                                            <td className="py-2 pr-4 font-medium">
                                                {request.customer?.name ?? '—'}
                                            </td>
                                            <td className="py-2 pr-4 text-right whitespace-nowrap">
                                                {formatMoney(
                                                    request.amount_cents,
                                                )}
                                            </td>
                                            <td className="py-2 pr-4 text-right">
                                                {request.installments}x
                                            </td>
                                            <td className="py-2 pr-4">
                                                <StatusBadge
                                                    status={request.status}
                                                />
                                            </td>
                                            <td className="py-2 pr-4 text-muted-foreground">
                                                {request.reason ?? '—'}
                                            </td>
                                            <td className="py-2 pr-4 whitespace-nowrap text-muted-foreground">
                                                {formatDate(request.created_at)}
                                            </td>
                                            {canDecide && (
                                                <td className="py-2 text-right">
                                                    {request.status ===
                                                        'pending' && (
                                                        <DecideActions
                                                            creditRequest={
                                                                request
                                                            }
                                                        />
                                                    )}
                                                </td>
                                            )}
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>

                        <div className="flex flex-wrap items-center justify-between gap-2">
                            <p className="text-xs text-muted-foreground">
                                Showing {creditRequests.meta.from ?? 0}–
                                {creditRequests.meta.to ?? 0} of{' '}
                                {creditRequests.meta.total}
                            </p>
                            <Pagination links={creditRequests.meta.links} />
                        </div>
                    </CardContent>
                </Card>
            </div>
        </>
    );
}

CreditRequestsIndex.layout = {
    breadcrumbs: [
        {
            title: 'Dashboard',
            href: dashboard(),
        },
        {
            title: 'Credit requests',
            href: index(),
        },
    ],
};
