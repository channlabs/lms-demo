import { CalendarIcon } from 'lucide-react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import { Calendar } from '@/components/ui/calendar';
import { Input } from '@/components/ui/input';
import {
    Popover,
    PopoverContent,
    PopoverTrigger,
} from '@/components/ui/popover';
import { cn } from '@/lib/utils';

type DateTimePickerProps = {
    id?: string;
    /** Submitted as an ISO 8601 string through a hidden input, so it works inside Inertia's `<Form>`. */
    name?: string;
    defaultValue?: string | null;
    onChange?: (value: string | null) => void;
    placeholder?: string;
    disabled?: boolean;
    className?: string;
};

const displayFormatter = new Intl.DateTimeFormat('en-US', {
    dateStyle: 'medium',
    timeStyle: 'short',
});

function pad(value: number): string {
    return value.toString().padStart(2, '0');
}

/**
 * ISO 8601 in UTC, so the server stores the exact moment whatever the browser's timezone is.
 */
function toValue(date: Date): string {
    return date.toISOString();
}

function parseValue(value?: string | null): Date | undefined {
    if (!value) {
        return undefined;
    }

    const date = new Date(value);

    return Number.isNaN(date.getTime()) ? undefined : date;
}

export function DateTimePicker({
    id,
    name,
    defaultValue,
    onChange,
    placeholder = 'Pick a date & time',
    disabled = false,
    className,
}: DateTimePickerProps) {
    const [date, setDate] = useState<Date | undefined>(() =>
        parseValue(defaultValue),
    );

    function update(next: Date | undefined): void {
        setDate(next);
        onChange?.(next ? toValue(next) : null);
    }

    function selectDay(day: Date | undefined): void {
        if (!day) {
            update(undefined);

            return;
        }

        const next = new Date(day);
        next.setHours(date?.getHours() ?? 23, date?.getMinutes() ?? 59, 0, 0);
        update(next);
    }

    function changeTime(time: string): void {
        const [hours, minutes] = time.split(':').map(Number);

        if (Number.isNaN(hours) || Number.isNaN(minutes)) {
            return;
        }

        const next = new Date(date ?? new Date());
        next.setHours(hours, minutes, 0, 0);
        update(next);
    }

    return (
        <>
            <Popover>
                <PopoverTrigger
                    render={
                        <Button
                            id={id}
                            type="button"
                            variant="outline"
                            disabled={disabled}
                            className={cn(
                                'w-full justify-start font-normal',
                                !date && 'text-muted-foreground',
                                className,
                            )}
                        />
                    }
                >
                    <CalendarIcon />
                    {date ? displayFormatter.format(date) : placeholder}
                </PopoverTrigger>
                <PopoverContent className="w-auto p-0" align="start">
                    <Calendar
                        mode="single"
                        selected={date}
                        onSelect={selectDay}
                        defaultMonth={date}
                    />
                    <div className="flex items-center gap-2 border-t p-3">
                        <Input
                            type="time"
                            aria-label="Time"
                            value={
                                date
                                    ? `${pad(date.getHours())}:${pad(date.getMinutes())}`
                                    : ''
                            }
                            onChange={(event) => changeTime(event.target.value)}
                        />
                        {date && (
                            <Button
                                type="button"
                                variant="ghost"
                                size="sm"
                                onClick={() => update(undefined)}
                            >
                                Clear
                            </Button>
                        )}
                    </div>
                </PopoverContent>
            </Popover>
            {name && (
                <input
                    type="hidden"
                    name={name}
                    value={date ? toValue(date) : ''}
                />
            )}
        </>
    );
}
