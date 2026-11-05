import { Form, Head, router, usePage } from '@inertiajs/react';
import { Lock, LockOpen, Pencil, Plus } from 'lucide-react';
import { useState } from 'react';
import { ConfirmDeleteButton } from '@/components/confirm-delete-button';
import InputError from '@/components/input-error';
import { Pagination } from '@/components/pagination';
import PasswordInput from '@/components/password-input';
import { SearchInput } from '@/components/search-input';
import { Badge } from '@/components/ui/badge';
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
import { index as incomingGoodsIndex } from '@/routes/incoming-goods';
import { destroy, index, store, toggleLock, update } from '@/routes/users';
import type { ManagedUser, Paginated, SelectOption } from '@/types';

type Props = {
    users: Paginated<ManagedUser>;
    roles: SelectOption[];
    filters: { search: string; role: string };
};

export default function UsersIndex({ users, roles, filters }: Props) {
    const { auth } = usePage().props;
    const { apply } = useTableFilters(index.url(), filters);
    const [isFormOpen, setIsFormOpen] = useState(false);
    const [editing, setEditing] = useState<ManagedUser | null>(null);

    const openForm = (user: ManagedUser | null) => {
        setEditing(user);
        setIsFormOpen(true);
    };

    const roleLabel = (value: string) =>
        roles.find((role) => role.value === value)?.label ?? value;

    return (
        <>
            <Head title="Manajemen User" />

            <Card>
                <CardToolbar>
                    <Button onClick={() => openForm(null)}>
                        <Plus /> Tambah Data
                    </Button>
                    <div className="flex flex-col gap-2 sm:flex-row">
                        <NativeSelect
                            value={filters.role}
                            onChange={(event) =>
                                apply({ role: event.target.value })
                            }
                            aria-label="Filter role"
                            className="sm:w-36"
                        >
                            <option value="">Semua Role</option>
                            {roles.map((role) => (
                                <option key={role.value} value={role.value}>
                                    {role.label}
                                </option>
                            ))}
                        </NativeSelect>
                        <SearchInput
                            defaultValue={filters.search}
                            onSearch={(search) => apply({ search })}
                        />
                    </div>
                </CardToolbar>

                <Table>
                    <thead>
                        <tr>
                            <TableHead className="w-12">No</TableHead>
                            <TableHead className="w-24">Action</TableHead>
                            <TableHead>Username</TableHead>
                            <TableHead>Nama</TableHead>
                            <TableHead>Email</TableHead>
                            <TableHead>Role</TableHead>
                        </tr>
                    </thead>
                    <tbody>
                        {users.data.length === 0 && <TableEmpty colSpan={6} />}
                        {users.data.map((user, rowIndex) => {
                            const isCurrentUser = user.id === auth.user.id;

                            return (
                                <tr key={user.id}>
                                    <TableCell>
                                        {(users.from ?? 1) + rowIndex}
                                    </TableCell>
                                    <TableCell>
                                        <div className="flex items-center gap-2">
                                            <button
                                                type="button"
                                                onClick={() => openForm(user)}
                                                className="text-slate-600 hover:text-primary"
                                                title="Ubah"
                                                aria-label="Ubah"
                                            >
                                                <Pencil className="size-4" />
                                            </button>
                                            {!isCurrentUser && (
                                                <>
                                                    <button
                                                        type="button"
                                                        onClick={() =>
                                                            router.patch(
                                                                toggleLock.url(
                                                                    user.id,
                                                                ),
                                                                {},
                                                                {
                                                                    preserveScroll: true,
                                                                },
                                                            )
                                                        }
                                                        className={
                                                            user.is_locked
                                                                ? 'text-amber-600 hover:text-amber-700'
                                                                : 'text-slate-600 hover:text-primary'
                                                        }
                                                        title={
                                                            user.is_locked
                                                                ? 'Buka kunci'
                                                                : 'Kunci'
                                                        }
                                                        aria-label={
                                                            user.is_locked
                                                                ? 'Buka kunci'
                                                                : 'Kunci'
                                                        }
                                                    >
                                                        {user.is_locked ? (
                                                            <Lock className="size-4" />
                                                        ) : (
                                                            <LockOpen className="size-4" />
                                                        )}
                                                    </button>
                                                    <ConfirmDeleteButton
                                                        action={destroy(
                                                            user.id,
                                                        )}
                                                        description={`User "${user.username}" akan dihapus permanen.`}
                                                    />
                                                </>
                                            )}
                                        </div>
                                    </TableCell>
                                    <TableCell>
                                        <span className="flex items-center gap-2">
                                            {user.username}
                                            {user.is_locked && (
                                                <Badge variant="outline">
                                                    Terkunci
                                                </Badge>
                                            )}
                                        </span>
                                    </TableCell>
                                    <TableCell>{user.name}</TableCell>
                                    <TableCell>{user.email}</TableCell>
                                    <TableCell>
                                        {roleLabel(user.role)}
                                    </TableCell>
                                </tr>
                            );
                        })}
                    </tbody>
                </Table>

                <Pagination paginator={users} />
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
                                    <Label htmlFor="role">Role</Label>
                                    <NativeSelect
                                        id="role"
                                        name="role"
                                        defaultValue={editing?.role ?? 'admin'}
                                        aria-invalid={!!errors.role}
                                    >
                                        {roles.map((role) => (
                                            <option
                                                key={role.value}
                                                value={role.value}
                                            >
                                                {role.label}
                                            </option>
                                        ))}
                                    </NativeSelect>
                                    <InputError message={errors.role} />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="username">Username</Label>
                                    <Input
                                        id="username"
                                        name="username"
                                        maxLength={100}
                                        autoComplete="off"
                                        defaultValue={editing?.username}
                                        aria-invalid={!!errors.username}
                                    />
                                    <InputError message={errors.username} />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="password">Password</Label>
                                    <PasswordInput
                                        id="password"
                                        name="password"
                                        maxLength={100}
                                        autoComplete="new-password"
                                        placeholder={
                                            editing
                                                ? 'Kosongkan jika tidak diubah'
                                                : undefined
                                        }
                                        aria-invalid={!!errors.password}
                                    />
                                    <InputError message={errors.password} />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="name">Nama</Label>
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
                                    <Label htmlFor="email">Email</Label>
                                    <Input
                                        id="email"
                                        name="email"
                                        type="email"
                                        maxLength={100}
                                        defaultValue={editing?.email}
                                        aria-invalid={!!errors.email}
                                    />
                                    <InputError message={errors.email} />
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

UsersIndex.layout = {
    title: 'Manajemen User',
    breadcrumbs: [
        { title: 'Home', href: incomingGoodsIndex() },
        { title: 'Manajemen User', href: index() },
    ],
};
