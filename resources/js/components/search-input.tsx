import { Search } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import { Input } from '@/components/ui/input';

type Props = {
    defaultValue?: string;
    placeholder?: string;
    onSearch: (value: string) => void;
};

export function SearchInput({
    defaultValue = '',
    placeholder = 'Cari data..',
    onSearch,
}: Props) {
    const [value, setValue] = useState(defaultValue);

    const submit = (event: FormEvent) => {
        event.preventDefault();
        onSearch(value.trim());
    };

    return (
        <form onSubmit={submit} className="flex w-full sm:w-56">
            <Input
                type="search"
                value={value}
                onChange={(event) => setValue(event.target.value)}
                placeholder={placeholder}
                aria-label="Cari data"
                className="rounded-r-none"
            />
            <button
                type="submit"
                className="rounded-r-md border border-l-0 px-3 text-muted-foreground hover:bg-accent"
                aria-label="Cari"
            >
                <Search className="size-4" />
            </button>
        </form>
    );
}
