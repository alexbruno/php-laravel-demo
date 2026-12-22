import { Link } from '@inertiajs/react';
import type { PaginationLink } from '@/types/domain';

export default function Pagination({ links }: { links: PaginationLink[] }) {
    if (links.length <= 3) {
        return null;
    }

    return (
        <nav
            className="flex flex-wrap items-center gap-1"
            aria-label="Pagination"
        >
            {links.map((link, index) => {
                const label = link.label
                    .replace('&laquo;', '«')
                    .replace('&raquo;', '»');

                if (link.url === null) {
                    return (
                        <span
                            key={index}
                            className="rounded-md border px-3 py-1 text-sm text-muted-foreground opacity-50"
                        >
                            {label}
                        </span>
                    );
                }

                return (
                    <Link
                        key={index}
                        href={link.url}
                        preserveState
                        className={
                            link.active
                                ? 'rounded-md border bg-primary px-3 py-1 text-sm text-primary-foreground'
                                : 'rounded-md border px-3 py-1 text-sm hover:bg-accent'
                        }
                    >
                        {label}
                    </Link>
                );
            })}
        </nav>
    );
}
