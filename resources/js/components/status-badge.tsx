import { Badge } from '@/components/ui/badge';

const styles: Record<string, string> = {
    active: 'border-transparent bg-emerald-500/15 text-emerald-700 dark:text-emerald-400',
    approved:
        'border-transparent bg-emerald-500/15 text-emerald-700 dark:text-emerald-400',
    pending:
        'border-transparent bg-amber-500/15 text-amber-700 dark:text-amber-400',
    rejected: 'border-transparent bg-red-500/15 text-red-700 dark:text-red-400',
    blocked: 'border-transparent bg-red-500/15 text-red-700 dark:text-red-400',
    frozen: 'border-transparent bg-red-500/15 text-red-700 dark:text-red-400',
    closed: 'border-transparent bg-neutral-500/15 text-neutral-700 dark:text-neutral-300',
};

export default function StatusBadge({ status }: { status: string }) {
    return (
        <Badge className={styles[status] ?? ''}>
            {status.charAt(0).toUpperCase() + status.slice(1)}
        </Badge>
    );
}
