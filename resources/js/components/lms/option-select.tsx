import {
    Select,
    SelectContent,
    SelectGroup,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { cn } from '@/lib/utils';
import type { Option } from '@/types';

type OptionSelectProps = {
    id?: string;
    /** Submitted through Base UI's hidden input, so it works inside Inertia's `<Form>`. */
    name?: string;
    options: Option[];
    defaultValue?: string | null;
    value?: string | null;
    onValueChange?: (value: string | null) => void;
    placeholder?: string;
    /** Adds a choice that submits an empty value (sent to Laravel as null). */
    emptyLabel?: string;
    invalid?: boolean;
    className?: string;
};

export function OptionSelect({
    id,
    name,
    options,
    defaultValue,
    value,
    onValueChange,
    placeholder = 'Select...',
    emptyLabel,
    invalid = false,
    className,
}: OptionSelectProps) {
    const items: { value: string | null; label: string }[] = [
        ...(emptyLabel ? [{ value: null, label: emptyLabel }] : []),
        ...options,
    ];

    return (
        <Select
            name={name}
            items={items}
            defaultValue={
                value === undefined ? (defaultValue ?? null) : undefined
            }
            value={value}
            onValueChange={(next) => onValueChange?.(next)}
        >
            <SelectTrigger
                id={id}
                aria-invalid={invalid || undefined}
                className={cn('w-full', className)}
            >
                <SelectValue placeholder={placeholder} />
            </SelectTrigger>
            <SelectContent>
                <SelectGroup>
                    {items.map((item) => (
                        <SelectItem key={item.value ?? ''} value={item.value}>
                            {item.label}
                        </SelectItem>
                    ))}
                </SelectGroup>
            </SelectContent>
        </Select>
    );
}
