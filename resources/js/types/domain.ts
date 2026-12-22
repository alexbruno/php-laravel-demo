export type Customer = {
    id: number;
    name: string;
    document: string;
    email: string;
    status: 'active' | 'blocked';
    accounts_count?: number;
    accounts?: Account[];
    created_at: string | null;
};

export type Account = {
    id: number;
    number: string;
    currency: string;
    balance_cents: number;
    balance: string;
    credit_limit_cents: number;
    credit_limit: string;
    available_limit_cents: number;
    available_limit: string;
    status: 'active' | 'frozen' | 'closed';
    customer?: Customer;
    created_at: string | null;
};

export type LedgerEntry = {
    id: number;
    account_id: number;
    type: string;
    type_label: string;
    direction: 'credit' | 'debit';
    amount_cents: number;
    amount: string;
    balance_after_cents: number;
    balance_after: string;
    description: string | null;
    reference: string | null;
    account?: Account;
    created_at: string | null;
};

export type CreditRequest = {
    id: number;
    amount_cents: number;
    amount: string;
    installments: number;
    status: 'pending' | 'approved' | 'rejected';
    reason: string | null;
    decided_at: string | null;
    customer?: Customer;
    created_at: string | null;
};

export type PaginationLink = {
    url: string | null;
    label: string;
    active: boolean;
};

export type Paginated<T> = {
    data: T[];
    links: {
        first: string | null;
        last: string | null;
        prev: string | null;
        next: string | null;
    };
    meta: {
        current_page: number;
        last_page: number;
        from: number | null;
        to: number | null;
        total: number;
        per_page: number;
        links: PaginationLink[];
    };
};
