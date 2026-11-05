import { Form, Head } from '@inertiajs/react';
import { Pencil, Plus } from 'lucide-react';
import { useState } from 'react';
import { ConfirmDeleteButton } from '@/components/confirm-delete-button';
import InputError from '@/components/input-error';
import { Pagination } from '@/components/pagination';
import { RupiahInput } from '@/components/rupiah-input';
import { SearchInput } from '@/components/search-input';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { NativeSelect } from '@/components/ui/native-select';
import {
    Card,
    CardToolbar,
    Table,
    TableCell,
    TableEmpty,
    TableHead,
} from '@/components/ui/table';
import { useTableFilters } from '@/hooks/use-table-filters';
import { formatRupiah } from '@/lib/format';
import { index as incomingGoodsIndex } from '@/routes/incoming-goods';
import { destroy, index, store, update } from '@/routes/sub-categories';
import type { Category, Paginated, SubCategory } from '@/types';

type Props = {
    subCategories: Paginated<SubCategory>;
    categories: Category[];
    filters: { search: string };
};

export default function SubCategoriesIndex({
    subCategories,
    categories,
    filters,
}: Props) {
    const { apply } = useTableFilters(index.url(), filters);
    const [isFormOpen, setIsFormOpen] = useState(false);
    const [editing, setEditing] = useState<SubCategory | null>(null);
    const [priceLimit, setPriceLimit] = useState<number | null>(null);

    const openForm = (subCategory: SubCategory | null) => {
        setEditing(subCategory);
        setPriceLimit(subCategory?.price_limit ?? null);
        setIsFormOpen(true);
    };

    return (
        <>
            <Head title="Sub Kategori" />

            <Card>
                <CardToolbar>
                    <Button onClick={() => openForm(null)}>
                        <Plus /> Tambah Data
                    </Button>
                    <SearchInput
                        defaultValue={filters.search}
                        onSearch={(search) => apply({ search })}
                    />
                </CardToolbar>

                <Table>
                    <thead>
                        <tr>
                            <TableHead className="w-12">No</TableHead>
                            <TableHead className="w-20">Action</TableHead>
                            <TableHead>Kategori Barang</TableHead>
                            <TableHead>Sub Kategori Barang</TableHead>
                            <TableHead className="text-right">
                                Batas Harga (Rp)
                            </TableHead>
                        </tr>
                    </thead>
                    <tbody>
                        {subCategories.data.length === 0 && (
                            <TableEmpty colSpan={5} />
                        )}
                        {subCategories.data.map((subCategory, rowIndex) => (
                            <tr key={subCategory.id}>
                                <TableCell>
                                    {(subCategories.from ?? 1) + rowIndex}
                                </TableCell>
                                <TableCell>
                                    <div className="flex items-center gap-2">
                                        <button
                                            type="button"
                                            onClick={() =>
                                                openForm(subCategory)
                                            }
                                            className="text-slate-600 hover:text-primary"
                                            title="Ubah"
                                            aria-label="Ubah"
                                        >
                                            <Pencil className="size-4" />
                                        </button>
                                        <ConfirmDeleteButton
                                            action={destroy(subCategory.id)}
                                            description={`Sub kategori "${subCategory.name}" akan dihapus permanen.`}
                                        />
                                    </div>
                                </TableCell>
                                <TableCell>
                                    {subCategory.category?.name}
                                </TableCell>
                                <TableCell>{subCategory.name}</TableCell>
                                <TableCell className="text-right">
                                    {formatRupiah(subCategory.price_limit)}
                                </TableCell>
                            </tr>
                        ))}
                    </tbody>
                </Table>

                <Pagination paginator={subCategories} />
            </Card>

            <Dialog open={isFormOpen} onOpenChange={setIsFormOpen}>
                <DialogContent className="sm:max-w-lg">
                    <DialogHeader>
                        <DialogTitle>Form</DialogTitle>
                    </DialogHeader>

                    <Form
                        key={editing?.id ?? 'new'}
                        {...(editing ? update.form(editing.id) : store.form())}
                        options={{ preserveScroll: true }}
                        onSuccess={() => setIsFormOpen(false)}
                        className="space-y-4"
                    >
                        {({ errors, processing }) => (
                            <>
                                <div className="grid gap-2">
                                    <Label htmlFor="category_id">
                                        Kategori
                                    </Label>
                                    <NativeSelect
                                        id="category_id"
                                        name="category_id"
                                        defaultValue={
                                            editing?.category_id ?? ''
                                        }
                                        className="sm:w-64"
                                        aria-invalid={!!errors.category_id}
                                    >
                                        <option value="">Pilih Kategori</option>
                                        {categories.map((category) => (
                                            <option
                                                key={category.id}
                                                value={category.id}
                                            >
                                                {category.name}
                                            </option>
                                        ))}
                                    </NativeSelect>
                                    <InputError message={errors.category_id} />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="name">
                                        Nama Sub Kategori
                                    </Label>
                                    <Input
                                        id="name"
                                        name="name"
                                        maxLength={100}
                                        defaultValue={editing?.name}
                                        aria-invalid={!!errors.name}
                                    />
                                    <InputError message={errors.name} />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="price_limit">
                                        Batas Harga
                                    </Label>
                                    <div className="sm:w-48">
                                        <RupiahInput
                                            id="price_limit"
                                            name="price_limit"
                                            value={priceLimit}
                                            onValueChange={setPriceLimit}
                                            aria-invalid={!!errors.price_limit}
                                        />
                                    </div>
                                    <InputError message={errors.price_limit} />
                                </div>
                                <DialogFooter>
                                    <DialogClose asChild>
                                        <Button
                                            type="button"
                                            className="bg-slate-500 hover:bg-slate-600"
                                        >
                                            Close
                                        </Button>
                                    </DialogClose>
                                    <Button type="submit" disabled={processing}>
                                        Submit
                                    </Button>
                                </DialogFooter>
                            </>
                        )}
                    </Form>
                </DialogContent>
            </Dialog>
        </>
    );
}

SubCategoriesIndex.layout = {
    title: 'Sub Kategori',
    breadcrumbs: [
        { title: 'Home', href: incomingGoodsIndex() },
        { title: 'Master Data', href: index() },
        { title: 'Sub Kategori', href: index() },
    ],
};
