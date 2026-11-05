import { Form, Head } from '@inertiajs/react';
import { Pencil, Plus } from 'lucide-react';
import { useState } from 'react';
import { ConfirmDeleteButton } from '@/components/confirm-delete-button';
import InputError from '@/components/input-error';
import { Pagination } from '@/components/pagination';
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
import {
    Card,
    CardToolbar,
    Table,
    TableCell,
    TableEmpty,
    TableHead,
} from '@/components/ui/table';
import { useTableFilters } from '@/hooks/use-table-filters';
import { destroy, index, store, update } from '@/routes/categories';
import { index as incomingGoodsIndex } from '@/routes/incoming-goods';
import type { Category, Paginated } from '@/types';

type Props = {
    categories: Paginated<Category>;
    filters: { search: string };
};

export default function CategoriesIndex({ categories, filters }: Props) {
    const { apply } = useTableFilters(index.url(), filters);
    const [isFormOpen, setIsFormOpen] = useState(false);
    const [editing, setEditing] = useState<Category | null>(null);

    const openForm = (category: Category | null) => {
        setEditing(category);
        setIsFormOpen(true);
    };

    return (
        <>
            <Head title="Kategori" />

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
                            <TableHead>Kode</TableHead>
                            <TableHead>Nama Kategori</TableHead>
                        </tr>
                    </thead>
                    <tbody>
                        {categories.data.length === 0 && (
                            <TableEmpty colSpan={4} />
                        )}
                        {categories.data.map((category, rowIndex) => (
                            <tr key={category.id}>
                                <TableCell>
                                    {(categories.from ?? 1) + rowIndex}
                                </TableCell>
                                <TableCell>
                                    <div className="flex items-center gap-2">
                                        <button
                                            type="button"
                                            onClick={() => openForm(category)}
                                            className="text-slate-600 hover:text-primary"
                                            title="Ubah"
                                            aria-label="Ubah"
                                        >
                                            <Pencil className="size-4" />
                                        </button>
                                        <ConfirmDeleteButton
                                            action={destroy(category.id)}
                                            description={`Kategori "${category.name}" akan dihapus permanen.`}
                                        />
                                    </div>
                                </TableCell>
                                <TableCell>{category.code}</TableCell>
                                <TableCell>{category.name}</TableCell>
                            </tr>
                        ))}
                    </tbody>
                </Table>

                <Pagination paginator={categories} />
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
                                    <Label htmlFor="code">Kode Kategori</Label>
                                    <Input
                                        id="code"
                                        name="code"
                                        maxLength={10}
                                        defaultValue={editing?.code}
                                        className="w-32 uppercase"
                                        aria-invalid={!!errors.code}
                                    />
                                    <InputError message={errors.code} />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="name">Nama Kategori</Label>
                                    <Input
                                        id="name"
                                        name="name"
                                        maxLength={100}
                                        defaultValue={editing?.name}
                                        aria-invalid={!!errors.name}
                                    />
                                    <InputError message={errors.name} />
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

CategoriesIndex.layout = {
    title: 'Kategori',
    breadcrumbs: [
        { title: 'Home', href: incomingGoodsIndex() },
        { title: 'Master Data', href: index() },
        { title: 'Kategori', href: index() },
    ],
};
