import { Link } from '@inertiajs/react';
import { Pencil } from 'lucide-react';
import type { ReactNode } from 'react';
import { ConfirmDeleteButton } from '@/components/confirm-delete-button';
import { Table, TableCell, TableEmpty, TableHead } from '@/components/ui/table';
import { formatRupiah } from '@/lib/format';
import { destroy, edit } from '@/routes/incoming-goods';
import type { IncomingGoodListItem } from '@/types';

type Props = {
    rows: IncomingGoodListItem[];
    firstRowNumber: number;
    renderHeader?: (
        column: 'date' | 'origin' | 'total',
        label: string,
    ) => ReactNode;
    renderExtraActions?: (row: IncomingGoodListItem) => ReactNode;
    renderStatus: (row: IncomingGoodListItem) => ReactNode;
};

/**
 * Incoming goods table where each record spans one row per item.
 */
export function IncomingGoodsTable({
    rows,
    firstRowNumber,
    renderHeader = (_, label) => label,
    renderExtraActions,
    renderStatus,
}: Props) {
    return (
        <Table className="text-[13px] [&_td]:px-2 [&_th]:px-2">
            <thead>
                <tr>
                    <TableHead className="w-10">No</TableHead>
                    <TableHead className="w-20">Action</TableHead>
                    <TableHead>{renderHeader('date', 'Tanggal')}</TableHead>
                    <TableHead>
                        {renderHeader('origin', 'Asal Barang')}
                    </TableHead>
                    <TableHead>Penerima</TableHead>
                    <TableHead>Sub Kategori</TableHead>
                    <TableHead>Kode</TableHead>
                    <TableHead>Nama</TableHead>
                    <TableHead className="text-right">Harga (Rp.)</TableHead>
                    <TableHead className="text-right">Jumlah</TableHead>
                    <TableHead className="text-right">
                        {renderHeader('total', 'Total (Rp.)')}
                    </TableHead>
                    <TableHead className="text-center">Status</TableHead>
                </tr>
            </thead>
            <tbody>
                {rows.length === 0 && <TableEmpty colSpan={12} />}
                {rows.map((row, rowIndex) => {
                    const span = Math.max(row.items.length, 1);
                    const items = row.items.length ? row.items : [null];

                    return items.map((item, itemIndex) => (
                        <tr
                            key={`${row.id}-${item?.id ?? 'empty'}`}
                            className="even:[&>td.item]:bg-slate-50"
                        >
                            {itemIndex === 0 && (
                                <>
                                    <TableCell
                                        rowSpan={span}
                                        className="align-top"
                                    >
                                        {firstRowNumber + rowIndex}
                                    </TableCell>
                                    <TableCell
                                        rowSpan={span}
                                        className="align-top"
                                    >
                                        <div className="flex items-center gap-2">
                                            {row.can.update && (
                                                <Link
                                                    href={edit(row.id)}
                                                    className="text-slate-600 hover:text-primary"
                                                    title="Ubah"
                                                    aria-label="Ubah"
                                                >
                                                    <Pencil className="size-4" />
                                                </Link>
                                            )}
                                            {renderExtraActions?.(row)}
                                            {row.can.delete && (
                                                <ConfirmDeleteButton
                                                    action={destroy(row.id)}
                                                    description={`Data barang masuk dari "${row.origin}" beserta seluruh barangnya akan dihapus permanen.`}
                                                />
                                            )}
                                        </div>
                                    </TableCell>
                                    <TableCell
                                        rowSpan={span}
                                        className="align-top whitespace-nowrap"
                                    >
                                        {row.created_at}
                                    </TableCell>
                                    <TableCell
                                        rowSpan={span}
                                        className="align-top"
                                    >
                                        {row.origin}
                                    </TableCell>
                                    <TableCell
                                        rowSpan={span}
                                        className="align-top"
                                    >
                                        {row.operator}
                                    </TableCell>
                                    <TableCell
                                        rowSpan={span}
                                        className="align-top"
                                    >
                                        <div>{row.sub_category}</div>
                                        <div className="text-xs text-muted-foreground">
                                            {row.category}
                                        </div>
                                    </TableCell>
                                </>
                            )}
                            <TableCell className="item">{item?.code}</TableCell>
                            <TableCell className="item">{item?.name}</TableCell>
                            <TableCell className="item text-right">
                                {item && formatRupiah(item.price)}
                            </TableCell>
                            <TableCell className="item text-right whitespace-nowrap">
                                {item && `${item.quantity} ${item.unit}`}
                            </TableCell>
                            <TableCell className="item text-right">
                                {item && formatRupiah(item.total)}
                            </TableCell>
                            {itemIndex === 0 && (
                                <TableCell
                                    rowSpan={span}
                                    className="text-center align-top"
                                >
                                    {renderStatus(row)}
                                    <div className="mt-1 text-xs font-medium whitespace-nowrap text-slate-600">
                                        {formatRupiah(row.grand_total)}
                                    </div>
                                </TableCell>
                            )}
                        </tr>
                    ));
                })}
            </tbody>
        </Table>
    );
}
