import { Head, Link, router } from '@inertiajs/react';
import {
    ArrowDown,
    ArrowUp,
    ArrowUpDown,
    CircleCheck,
    CircleMinus,
    FileSpreadsheet,
    Paperclip,
    Plus,
    Printer,
} from 'lucide-react';
import { IncomingGoodsTable } from '@/components/incoming-goods-table';
import { Pagination } from '@/components/pagination';
import { SearchInput } from '@/components/search-input';
import { Button } from '@/components/ui/button';
import { NativeSelect } from '@/components/ui/native-select';
import { Card, CardToolbar } from '@/components/ui/table';
import { useTableFilters } from '@/hooks/use-table-filters';
import {
    attachment,
    create,
    exportMethod,
    index,
    print,
    toggleVerification,
} from '@/routes/incoming-goods';
import type {
    Category,
    IncomingGoodListItem,
    Paginated,
    SubCategory,
} from '@/types';

type SortColumn = 'date' | 'origin' | 'total';

type Filters = {
    category_id: number | null;
    sub_category_id: number | null;
    year: number | null;
    search: string;
    sort: SortColumn;
    direction: 'asc' | 'desc';
};

type Props = {
    incomingGoods: Paginated<IncomingGoodListItem>;
    filters: Filters;
    categories: Category[];
    subCategories: SubCategory[];
    years: number[];
};

export default function IncomingGoodsIndex({
    incomingGoods,
    filters,
    categories,
    subCategories,
    years,
}: Props) {
    const { apply } = useTableFilters(index.url(), filters);

    const visibleSubCategories = filters.category_id
        ? subCategories.filter(
              (subCategory) => subCategory.category_id === filters.category_id,
          )
        : subCategories;

    const sortBy = (column: SortColumn) => {
        apply({
            sort: column,
            direction:
                filters.sort === column && filters.direction === 'desc'
                    ? 'asc'
                    : 'desc',
        });
    };

    const renderSortableHeader = (column: SortColumn, label: string) => {
        const SortIcon =
            filters.sort !== column
                ? ArrowUpDown
                : filters.direction === 'asc'
                  ? ArrowUp
                  : ArrowDown;

        return (
            <button
                type="button"
                onClick={() => sortBy(column)}
                className="inline-flex items-center gap-1 uppercase hover:text-slate-800"
            >
                {label}
                <SortIcon className="size-3" />
            </button>
        );
    };

    const exportUrl = exportMethod.url({
        query: Object.fromEntries(
            Object.entries(filters).filter(
                ([, value]) => value !== null && value !== '',
            ),
        ),
    });

    const toggleVerified = (row: IncomingGoodListItem) => {
        router.patch(
            toggleVerification.url(row.id),
            {},
            { preserveScroll: true, preserveState: true },
        );
    };

    return (
        <>
            <Head title="Barang Masuk" />

            <Card>
                <CardToolbar>
                    <div className="flex gap-2">
                        <Button asChild>
                            <Link href={create()}>
                                <Plus /> Tambah Data
                            </Link>
                        </Button>
                        <Button
                            variant="outline"
                            asChild
                            className="border-green-600 text-green-700 hover:bg-green-50 hover:text-green-800"
                        >
                            <a href={exportUrl}>
                                <FileSpreadsheet /> Export Excel
                            </a>
                        </Button>
                    </div>

                    <div className="flex flex-col gap-2 sm:flex-row sm:flex-wrap sm:items-center">
                        <NativeSelect
                            value={filters.category_id ?? ''}
                            onChange={(event) =>
                                apply({
                                    category_id: event.target.value,
                                    sub_category_id: null,
                                })
                            }
                            aria-label="Filter kategori"
                            className="sm:w-44"
                        >
                            <option value="">Semua Kategori</option>
                            {categories.map((category) => (
                                <option key={category.id} value={category.id}>
                                    {category.name}
                                </option>
                            ))}
                        </NativeSelect>
                        <NativeSelect
                            value={filters.sub_category_id ?? ''}
                            onChange={(event) =>
                                apply({ sub_category_id: event.target.value })
                            }
                            aria-label="Filter sub kategori"
                            className="sm:w-44"
                        >
                            <option value="">Semua Sub Kategori</option>
                            {visibleSubCategories.map((subCategory) => (
                                <option
                                    key={subCategory.id}
                                    value={subCategory.id}
                                >
                                    {subCategory.name}
                                </option>
                            ))}
                        </NativeSelect>
                        <NativeSelect
                            value={filters.year ?? ''}
                            onChange={(event) =>
                                apply({ year: event.target.value })
                            }
                            aria-label="Filter tahun"
                            className="sm:w-36"
                        >
                            <option value="">Semua Tahun</option>
                            {years.map((year) => (
                                <option key={year} value={year}>
                                    {year}
                                </option>
                            ))}
                        </NativeSelect>
                        <SearchInput
                            defaultValue={filters.search}
                            placeholder="Cari asal barang / sub kategori"
                            onSearch={(search) => apply({ search })}
                        />
                    </div>
                </CardToolbar>

                <IncomingGoodsTable
                    rows={incomingGoods.data}
                    firstRowNumber={incomingGoods.from ?? 1}
                    renderHeader={renderSortableHeader}
                    renderExtraActions={(row) => (
                        <>
                            <a
                                href={print.url(row.id)}
                                target="_blank"
                                rel="noopener"
                                className="text-slate-600 hover:text-primary"
                                title="Cetak surat masuk"
                                aria-label="Cetak surat masuk"
                            >
                                <Printer className="size-4" />
                            </a>
                            {row.has_attachment && (
                                <a
                                    href={attachment.url(row.id)}
                                    className="text-slate-600 hover:text-primary"
                                    title="Unduh lampiran"
                                    aria-label="Unduh lampiran"
                                >
                                    <Paperclip className="size-4" />
                                </a>
                            )}
                        </>
                    )}
                    renderStatus={(row) => {
                        const Icon = row.is_verified
                            ? CircleCheck
                            : CircleMinus;
                        const label = row.is_verified
                            ? 'Terverifikasi'
                            : 'Belum diverifikasi';

                        if (!row.can.verify) {
                            return (
                                <Icon
                                    className={`mx-auto size-5 ${row.is_verified ? 'text-green-600' : 'text-slate-400'}`}
                                    aria-label={label}
                                />
                            );
                        }

                        return (
                            <button
                                type="button"
                                onClick={() => toggleVerified(row)}
                                role="switch"
                                aria-checked={row.is_verified}
                                title={
                                    row.is_verified
                                        ? 'Batalkan verifikasi'
                                        : 'Verifikasi data'
                                }
                                aria-label={label}
                                className={`rounded-full p-0.5 transition-colors ${row.is_verified ? 'text-green-600 hover:bg-green-50' : 'text-slate-400 hover:bg-slate-100 hover:text-green-600'}`}
                            >
                                <Icon className="size-5" />
                            </button>
                        );
                    }}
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
