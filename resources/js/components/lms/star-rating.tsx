import { Star } from 'lucide-react';
import { useState } from 'react';
import { cn } from '@/lib/utils';

const stars = [1, 2, 3, 4, 5];

/**
 * Read-only stars; partially filled stars are rounded to the nearest half.
 */
export function StarRating({
    value,
    className,
}: {
    value: number;
    className?: string;
}) {
    const rounded = Math.round(value * 2) / 2;

    return (
        <span
            className={cn('inline-flex items-center gap-0.5', className)}
            role="img"
            aria-label={`Rating ${value.toLocaleString('en-US')} out of 5`}
        >
            {stars.map((star) => (
                <span key={star} className="relative inline-flex">
                    <Star className="size-[1em] text-muted-foreground/40" />
                    {rounded >= star - 0.5 && (
                        <span
                            className="absolute inset-0 overflow-hidden"
                            style={{ width: rounded >= star ? '100%' : '50%' }}
                        >
                            <Star className="size-[1em] fill-amber-400 text-amber-400" />
                        </span>
                    )}
                </span>
            ))}
        </span>
    );
}

/**
 * Star picker that submits its value through a hidden input.
 */
export function StarRatingInput({
    name,
    defaultValue = 0,
    invalid = false,
}: {
    name: string;
    defaultValue?: number;
    invalid?: boolean;
}) {
    const [value, setValue] = useState(defaultValue);
    const [hovered, setHovered] = useState<number | null>(null);
    const shown = hovered ?? value;

    return (
        <div
            role="radiogroup"
            aria-label="Rating"
            aria-invalid={invalid}
            className="flex items-center gap-1"
            onMouseLeave={() => setHovered(null)}
        >
            {stars.map((star) => (
                <button
                    key={star}
                    type="button"
                    role="radio"
                    aria-checked={value === star}
                    aria-label={`${star} ${star === 1 ? 'star' : 'stars'}`}
                    className="rounded-sm p-0.5 outline-none focus-visible:ring-2 focus-visible:ring-ring"
                    onMouseEnter={() => setHovered(star)}
                    onClick={() => setValue(star)}
                >
                    <Star
                        className={cn(
                            'size-7 transition-colors',
                            star <= shown
                                ? 'fill-amber-400 text-amber-400'
                                : 'text-muted-foreground/40',
                        )}
                    />
                </button>
            ))}
            <input type="hidden" name={name} value={value || ''} />
        </div>
    );
}
