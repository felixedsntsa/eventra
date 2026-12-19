import { Link } from '@inertiajs/react'
import { buttonClassName } from './Button'
import type { Paginated } from '../../types'

type PaginationProps = {
    paginator: Pick<Paginated<unknown>, 'from' | 'to' | 'total' | 'prev_page_url' | 'next_page_url'>
}

export default function Pagination({ paginator }: PaginationProps) {
    if (paginator.total === 0) {
        return null
    }

    const hasPageLinks = paginator.prev_page_url !== null || paginator.next_page_url !== null

    return (
        <div className="flex flex-wrap items-center justify-between gap-3 text-sm text-muted">
            <span className="tabular-nums">
                Showing {paginator.from ?? 0} to {paginator.to ?? 0} of {paginator.total}
            </span>

            {hasPageLinks && (
                <nav aria-label="Pagination" className="flex items-center gap-2">
                    {paginator.prev_page_url && (
                        <Link
                            href={paginator.prev_page_url}
                            preserveScroll
                            className={buttonClassName({ variant: 'secondary', className: 'px-3.5' })}
                        >
                            Previous
                        </Link>
                    )}
                    {paginator.next_page_url && (
                        <Link
                            href={paginator.next_page_url}
                            preserveScroll
                            className={buttonClassName({ variant: 'secondary', className: 'px-3.5' })}
                        >
                            Next
                        </Link>
                    )}
                </nav>
            )}
        </div>
    )
}
