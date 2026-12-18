const dateTimeFormatter = new Intl.DateTimeFormat('en-US', {
    dateStyle: 'medium',
    timeStyle: 'short',
});

export function formatDateTime(value: string | null | undefined): string {
    return value ? dateTimeFormatter.format(new Date(value)) : '-';
}

export function formatFileSize(bytes: number): string {
    if (bytes < 1024) {
        return `${bytes} B`;
    }

    const units = ['KB', 'MB', 'GB'];
    let size = bytes / 1024;
    let unitIndex = 0;

    while (size >= 1024 && unitIndex < units.length - 1) {
        size /= 1024;
        unitIndex++;
    }

    return `${size.toFixed(size < 10 ? 1 : 0)} ${units[unitIndex]}`;
}

export function formatDuration(minutes: number): string {
    if (minutes < 60) {
        return `${minutes} min`;
    }

    const hours = Math.floor(minutes / 60);
    const rest = minutes % 60;

    return rest > 0 ? `${hours} h ${rest} min` : `${hours} h`;
}

const dateFormatter = new Intl.DateTimeFormat('en-US', { dateStyle: 'medium' });

export function formatDate(value: string | null | undefined): string {
    return value ? dateFormatter.format(new Date(value)) : '-';
}

const dayFormatter = new Intl.DateTimeFormat('en-US', {
    month: 'short',
    day: 'numeric',
});

/**
 * Formats a calendar day (YYYY-MM-DD) as e.g. "Sep 4", without shifting it to UTC.
 */
export function formatDay(value: string): string {
    return dayFormatter.format(new Date(`${value}T00:00:00`));
}

const relativeTimeFormatter = new Intl.RelativeTimeFormat('en-US', {
    numeric: 'auto',
});

const relativeTimeUnits: [Intl.RelativeTimeFormatUnit, number][] = [
    ['year', 60 * 60 * 24 * 365],
    ['month', 60 * 60 * 24 * 30],
    ['week', 60 * 60 * 24 * 7],
    ['day', 60 * 60 * 24],
    ['hour', 60 * 60],
    ['minute', 60],
];

/**
 * "5 minutes ago", "yesterday", ... for timestamps in the past.
 */
export function formatRelativeTime(value: string | null | undefined): string {
    if (!value) {
        return '-';
    }

    const seconds = Math.round((new Date(value).getTime() - Date.now()) / 1000);

    for (const [unit, unitSeconds] of relativeTimeUnits) {
        if (Math.abs(seconds) >= unitSeconds) {
            return relativeTimeFormatter.format(
                Math.round(seconds / unitSeconds),
                unit,
            );
        }
    }

    return 'just now';
}
