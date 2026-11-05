import { Head, Link, useForm, usePage } from '@inertiajs/react';
import { ArrowLeft, Paperclip, Plus, X } from 'lucide-react';
import type { FormEvent } from 'react';
import InputError from '@/components/input-error';
import { RupiahInput } from '@/components/rupiah-input';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { NativeSelect } from '@/components/ui/native-select';
import { Spinner } from '@/components/ui/spinner';
import { Card } from '@/components/ui/table';
import { formatRupiah } from '@/lib/format';
import {
    attachment as attachmentRoute,
    create,
    edit,
    index,
    store,
    update,
} from '@/routes/incoming-goods';
import type {
    Category,
    EditableIncomingGood,
    IncomingGoodFormItem,
    SubCategory,
} from '@/types';

type Props = {
    operators: { id: number; name: string }[];
    categories: Category[];
    subCategories: SubCategory[];
    incomingGood: EditableIncomingGood | null;
};

type FormData = {
    operator_id: string;
    category_id: string;
    sub_category_id: string;
    origin: string;
    letter_number: string;
    attachment: File | null;
    items: IncomingGoodFormItem[];
};

const emptyItem = (): IncomingGoodFormItem => ({
    name: '',
    price: null,
    quantity: '',
    unit: '',
    expired_at: '',
});

export default function IncomingGoodForm({
    operators,
    categories,
    subCategories,
    incomingGood,
}: Props) {
    const { auth } = usePage().props;
    const isAdmin = auth.user.role === 'admin';

    const form = useForm<FormData>({
        operator_id: String(
            incomingGood?.operator_id ?? (isAdmin ? '' : auth.user.id),
        ),
        category_id: String(incomingGood?.category_id ?? ''),
        sub_category_id: String(incomingGood?.sub_category_id ?? ''),
        origin: incomingGood?.origin ?? '',
        letter_number: incomingGood?.letter_number ?? '',
        attachment: null,
        items: incomingGood?.items.length
            ? incomingGood.items.map((item) => ({
                  ...item,
                  expired_at: item.expired_at ?? '',
              }))
            : [emptyItem()],
    });
    const { data, setData, processing } = form;
    const errors = form.errors as Record<string, string | undefined>;

    const availableSubCategories = subCategories.filter(
        (subCategory) => String(subCategory.category_id) === data.category_id,
    );
    const selectedSubCategory = subCategories.find(
        (subCategory) => String(subCategory.id) === data.sub_category_id,
    );

    const itemTotal = (item: IncomingGoodFormItem) =>
        (item.price ?? 0) * (Number(item.quantity) || 0);
    const grandTotal = data.items.reduce(
        (sum, item) => sum + itemTotal(item),
        0,
    );
    const exceedsPriceLimit =
        selectedSubCategory !== undefined &&
        grandTotal > selectedSubCategory.price_limit;

    const updateItem = <K extends keyof IncomingGoodFormItem>(
        rowIndex: number,
        field: K,
        value: IncomingGoodFormItem[K],
    ) => {
        setData(
            'items',
            data.items.map((item, index) =>
                index === rowIndex ? { ...item, [field]: value } : item,
            ),
        );
    };

    const submit = (event: FormEvent) => {
        event.preventDefault();

        if (incomingGood) {
            form.transform((formData) => ({ ...formData, _method: 'put' }));
            form.post(update.url(incomingGood.id), { forceFormData: true });

            return;
        }

        form.post(store.url(), { forceFormData: true });
    };

    return (
        <>
            <Head
                title={
                    incomingGood ? 'Ubah Barang Masuk' : 'Tambah Barang Masuk'
                }
            />

            <form onSubmit={submit} className="space-y-4">
                <Card>
                    <div className="border-b px-5 py-3 text-xs font-semibold tracking-wide uppercase">
                        Informasi Umum
                    </div>
                    <div className="grid gap-4 p-5">
                        <div className="grid gap-2 sm:w-56">
                            <Label htmlFor="operator_id">Operator</Label>
                            <NativeSelect
                                id="operator_id"
                                value={data.operator_id}
                                onChange={(event) =>
                                    setData('operator_id', event.target.value)
                                }
                                disabled={!isAdmin}
                                aria-invalid={!!errors.operator_id}
                            >
                                {isAdmin && (
                                    <option value="">Pilih Operator</option>
                                )}
                                {operators.map((operator) => (
                                    <option
                                        key={operator.id}
                                        value={operator.id}
                                    >
                                        {operator.name}
                                    </option>
                                ))}
                            </NativeSelect>
                            <InputError message={errors.operator_id} />
                        </div>

                        <div className="grid gap-2 sm:w-56">
                            <Label htmlFor="category_id">Kategori</Label>
                            <NativeSelect
                                id="category_id"
                                value={data.category_id}
                                onChange={(event) =>
                                    setData((current) => ({
                                        ...current,
                                        category_id: event.target.value,
                                        sub_category_id: '',
                                    }))
                                }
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

                        <div className="grid gap-4 sm:grid-cols-[14rem_14rem]">
                            <div className="grid gap-2">
                                <Label htmlFor="sub_category_id">
                                    Sub Kategori
                                </Label>
                                <NativeSelect
                                    id="sub_category_id"
                                    value={data.sub_category_id}
                                    onChange={(event) =>
                                        setData(
                                            'sub_category_id',
                                            event.target.value,
                                        )
                                    }
                                    disabled={!data.category_id}
                                    aria-invalid={!!errors.sub_category_id}
                                >
                                    <option value="">Pilih Sub Kategori</option>
                                    {availableSubCategories.map(
                                        (subCategory) => (
                                            <option
                                                key={subCategory.id}
                                                value={subCategory.id}
                                            >
                                                {subCategory.name}
                                            </option>
                                        ),
                                    )}
                                </NativeSelect>
                                <InputError message={errors.sub_category_id} />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="price_limit">Batas Harga</Label>
                                <Input
                                    id="price_limit"
                                    readOnly
                                    value={formatRupiah(
                                        selectedSubCategory?.price_limit,
                                    )}
                                    className="bg-muted"
                                />
                            </div>
                        </div>

                        <div className="grid gap-2 sm:max-w-md">
                            <Label htmlFor="origin">Asal Barang</Label>
                            <Input
                                id="origin"
                                value={data.origin}
                                maxLength={200}
                                onChange={(event) =>
                                    setData('origin', event.target.value)
                                }
                                aria-invalid={!!errors.origin}
                            />
                            <InputError message={errors.origin} />
                        </div>

                        <div className="grid gap-4 sm:grid-cols-[14rem_1fr]">
                            <div className="grid gap-2">
                                <Label htmlFor="letter_number">
                                    Nomor Surat
                                </Label>
                                <Input
                                    id="letter_number"
                                    value={data.letter_number}
                                    maxLength={100}
                                    onChange={(event) =>
                                        setData(
                                            'letter_number',
                                            event.target.value,
                                        )
                                    }
                                    aria-invalid={!!errors.letter_number}
                                />
                                <InputError message={errors.letter_number} />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="attachment">Lampiran</Label>
                                <Input
                                    id="attachment"
                                    type="file"
                                    accept=".doc,.docx,.zip"
                                    onChange={(event) =>
                                        setData(
                                            'attachment',
                                            event.target.files?.[0] ?? null,
                                        )
                                    }
                                    className="sm:max-w-xs"
                                    aria-invalid={!!errors.attachment}
                                />
                                {incomingGood?.attachment_name && (
                                    <a
                                        href={attachmentRoute.url(
                                            incomingGood.id,
                                        )}
                                        className="flex items-center gap-1 text-xs text-primary hover:underline"
                                    >
                                        <Paperclip className="size-3" />
                                        {incomingGood.attachment_name}
                                    </a>
                                )}
                                <p className="text-xs text-muted-foreground">
                                    Format doc, docx, atau zip (maks. 10 MB).
                                </p>
                                <InputError message={errors.attachment} />
                            </div>
                        </div>
                    </div>
                </Card>

                <Card>
                    <div className="border-b px-5 py-3 text-xs font-semibold tracking-wide uppercase">
                        Informasi Barang
                    </div>
                    <div className="space-y-3 overflow-x-auto p-5">
                        <div className="hidden min-w-[56rem] grid-cols-[1.6fr_1fr_5rem_5rem_1fr_9rem_2.5rem] gap-2 text-sm font-medium lg:grid">
                            <span>Nama Barang</span>
                            <span>Harga (Rp.)</span>
                            <span>Jumlah</span>
                            <span>Satuan</span>
                            <span>Total</span>
                            <span>Tgl. Expired</span>
                            <span />
                        </div>

                        {data.items.map((item, rowIndex) => (
                            <div key={rowIndex} className="space-y-1">
                                <div className="grid gap-2 lg:min-w-[56rem] lg:grid-cols-[1.6fr_1fr_5rem_5rem_1fr_9rem_2.5rem]">
                                    <Input
                                        value={item.name}
                                        maxLength={200}
                                        placeholder="Nama Barang"
                                        aria-label="Nama Barang"
                                        onChange={(event) =>
                                            updateItem(
                                                rowIndex,
                                                'name',
                                                event.target.value,
                                            )
                                        }
                                        aria-invalid={
                                            !!errors[`items.${rowIndex}.name`]
                                        }
                                    />
                                    <RupiahInput
                                        value={item.price}
                                        aria-label="Harga"
                                        onValueChange={(value) =>
                                            updateItem(rowIndex, 'price', value)
                                        }
                                        aria-invalid={
                                            !!errors[`items.${rowIndex}.price`]
                                        }
                                    />
                                    <Input
                                        type="number"
                                        min={1}
                                        value={item.quantity}
                                        placeholder="Jumlah"
                                        aria-label="Jumlah"
                                        onChange={(event) =>
                                            updateItem(
                                                rowIndex,
                                                'quantity',
                                                event.target.value,
                                            )
                                        }
                                        aria-invalid={
                                            !!errors[
                                                `items.${rowIndex}.quantity`
                                            ]
                                        }
                                    />
                                    <Input
                                        value={item.unit}
                                        maxLength={40}
                                        placeholder="Buah"
                                        aria-label="Satuan"
                                        className="bg-slate-50"
                                        onChange={(event) =>
                                            updateItem(
                                                rowIndex,
                                                'unit',
                                                event.target.value,
                                            )
                                        }
                                        aria-invalid={
                                            !!errors[`items.${rowIndex}.unit`]
                                        }
                                    />
                                    <RupiahInput
                                        value={itemTotal(item)}
                                        onValueChange={() => undefined}
                                        readOnly
                                        tabIndex={-1}
                                        aria-label="Total"
                                        className="bg-muted"
                                    />
                                    <Input
                                        type="date"
                                        value={item.expired_at ?? ''}
                                        aria-label="Tgl. Expired"
                                        onChange={(event) =>
                                            updateItem(
                                                rowIndex,
                                                'expired_at',
                                                event.target.value,
                                            )
                                        }
                                        aria-invalid={
                                            !!errors[
                                                `items.${rowIndex}.expired_at`
                                            ]
                                        }
                                    />
                                    {rowIndex === 0 ? (
                                        <button
                                            type="button"
                                            onClick={() =>
                                                setData('items', [
                                                    ...data.items,
                                                    emptyItem(),
                                                ])
                                            }
                                            className="flex size-9 items-center justify-center rounded-full border-2 border-primary text-primary hover:bg-primary/10"
                                            title="Tambah barang"
                                            aria-label="Tambah barang"
                                        >
                                            <Plus className="size-4" />
                                        </button>
                                    ) : (
                                        <button
                                            type="button"
                                            onClick={() =>
                                                setData(
                                                    'items',
                                                    data.items.filter(
                                                        (_, index) =>
                                                            index !== rowIndex,
                                                    ),
                                                )
                                            }
                                            className="flex size-9 items-center justify-center rounded-full bg-red-600 text-white hover:bg-red-700"
                                            title="Hapus barang"
                                            aria-label="Hapus barang"
                                        >
                                            <X className="size-4" />
                                        </button>
                                    )}
                                </div>
                                {[
                                    'name',
                                    'price',
                                    'quantity',
                                    'unit',
                                    'expired_at',
                                ].map((field) => (
                                    <InputError
                                        key={field}
                                        message={
                                            errors[`items.${rowIndex}.${field}`]
                                        }
                                    />
                                ))}
                            </div>
                        ))}

                        <div className="flex flex-col items-end gap-1 border-t pt-3 text-sm">
                            <div>
                                Total Keseluruhan:{' '}
                                <span className="font-semibold">
                                    Rp {formatRupiah(grandTotal) || '0'}
                                </span>
                            </div>
                            {exceedsPriceLimit && (
                                <p className="text-red-600">
                                    Total melebihi batas harga sub kategori (Rp{' '}
                                    {formatRupiah(
                                        selectedSubCategory.price_limit,
                                    )}
                                    ).
                                </p>
                            )}
                            <InputError message={errors.items} />
                        </div>
                    </div>
                </Card>

                <div className="flex gap-2">
                    <Button variant="outline" asChild>
                        <Link href={index()}>
                            <ArrowLeft /> Kembali
                        </Link>
                    </Button>
                    <Button
                        type="submit"
                        disabled={processing || exceedsPriceLimit}
                        className="min-w-24"
                    >
                        {processing && <Spinner />}
                        Simpan
                    </Button>
                </div>
            </form>
        </>
    );
}

IncomingGoodForm.layout = (props: Props) => ({
    title: props.incomingGood ? 'Ubah Barang Masuk' : 'Tambah Barang Masuk',
    breadcrumbs: [
        { title: 'Home', href: index() },
        { title: 'Barang Masuk', href: index() },
        props.incomingGood
            ? { title: 'Ubah', href: edit(props.incomingGood.id) }
            : { title: 'Tambah', href: create() },
    ],
});
