import { Head, Link } from '@inertiajs/react';
import { CircleCheck, CircleMinus, Plus } from 'lucide-react';
import { IncomingGoodsTable } from '@/components/incoming-goods-table';
import { Pagination } from '@/components/pagination';
import { Button } from '@/components/ui/button';
import { Card, CardToolbar } from '@/components/ui/table';
import { create, index } from '@/routes/incoming-goods';
import type { IncomingGoodListItem, Paginated } from '@/types';

type Props = {
    incomingGoods: Paginated<IncomingGoodListItem>;
};

export default function IncomingGoodsIndex({ incomingGoods }: Props) {
    return (
        <>
            <Head title="Barang Masuk" />

            <Card>
                <CardToolbar>
                    <Button asChild>
                        <Link href={create()}>
                            <Plus /> Tambah Data
                        </Link>
                    </Button>
                </CardToolbar>

                <IncomingGoodsTable
                    rows={incomingGoods.data}
                    firstRowNumber={incomingGoods.from ?? 1}
                    renderStatus={(row) =>
                        row.is_verified ? (
                            <CircleCheck className="mx-auto size-5 text-green-600" />
                        ) : (
                            <CircleMinus className="mx-auto size-5 text-slate-400" />
                        )
                    }
                />

                <Pagination paginator={incomingGoods} />
            </Card>
        </>
    );
}

IncomingGoodsIndex.layout = {
    title: 'Barang Masuk',
    breadcrumbs: [
        { title: 'Home', href: index() },
        { title: 'Barang Masuk', href: index() },
    ],
};
