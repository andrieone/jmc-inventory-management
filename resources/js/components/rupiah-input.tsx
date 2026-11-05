import { Input } from '@/components/ui/input';
import { formatRupiah, parseRupiah } from '@/lib/format';
import { cn } from '@/lib/utils';

type Props = Omit<
    React.ComponentProps<'input'>,
    'value' | 'defaultValue' | 'onChange' | 'type'
> & {
    value: number | null;
    onValueChange: (value: number | null) => void;
    showPrefix?: boolean;
};

/**
 * Text input that shows a rupiah amount with thousand separators while exposing the raw number.
 */
export function RupiahInput({
    value,
    onValueChange,
    showPrefix = true,
    className,
    name,
    ...props
}: Props) {
    return (
        <div className="relative">
            <Input
                {...props}
                type="text"
                inputMode="numeric"
                value={formatRupiah(value)}
                onChange={(event) =>
                    onValueChange(parseRupiah(event.target.value))
                }
                className={cn('text-right', showPrefix && 'pr-9', className)}
            />
            {showPrefix && (
                <span className="pointer-events-none absolute top-1/2 right-3 -translate-y-1/2 text-xs text-muted-foreground">
                    Rp.
                </span>
            )}
            {name && <input type="hidden" name={name} value={value ?? ''} />}
        </div>
    );
}
