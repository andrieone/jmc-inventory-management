import { Head } from '@inertiajs/react';
import { index } from '@/routes/incoming-goods';

export default function IncomingGoodsIndex() {
    return (
        <>
            <Head title="Barang Masuk" />
            <div className="rounded-lg border bg-white p-6 text-sm text-muted-foreground">
                Belum ada data barang masuk.
            </div>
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
