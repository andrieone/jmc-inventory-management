import { cn } from '@/lib/utils';

function Table({ className, ...props }: React.ComponentProps<'table'>) {
    return (
        <div className="w-full overflow-x-auto">
            <table
                className={cn('w-full border-collapse text-sm', className)}
                {...props}
            />
        </div>
    );
}

function TableHead({ className, ...props }: React.ComponentProps<'th'>) {
    return (
        <th
            className={cn(
                'bg-slate-100 px-3 py-2.5 text-left text-[11px] font-semibold tracking-wide whitespace-nowrap text-slate-500 uppercase',
                className,
            )}
            {...props}
        />
    );
}

function TableCell({ className, ...props }: React.ComponentProps<'td'>) {
    return (
        <td
            className={cn('border-b px-3 py-2.5 align-middle', className)}
            {...props}
        />
    );
}

function TableEmpty({ colSpan }: { colSpan: number }) {
    return (
        <tr>
            <td
                colSpan={colSpan}
                className="px-3 py-10 text-center text-sm text-muted-foreground"
            >
                Tidak ada data.
            </td>
        </tr>
    );
}

function Card({ className, ...props }: React.ComponentProps<'div'>) {
    return (
        <div
            className={cn('rounded-lg border bg-white shadow-xs', className)}
            {...props}
        />
    );
}

function CardToolbar({ className, ...props }: React.ComponentProps<'div'>) {
    return (
        <div
            className={cn(
                'flex flex-col gap-3 p-4 sm:flex-row sm:flex-wrap sm:items-center sm:justify-between',
                className,
            )}
            {...props}
        />
    );
}

export { Card, CardToolbar, Table, TableCell, TableEmpty, TableHead };
