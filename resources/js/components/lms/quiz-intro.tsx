import { Form, Link, usePage } from '@inertiajs/react';
import {
    Award,
    Clock,
    ListChecks,
    PlayCircle,
    RotateCcw,
    Target,
} from 'lucide-react';
import type { ReactNode } from 'react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { FieldDescription, FieldError } from '@/components/ui/field';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { formatDateTime } from '@/lib/format';
import {
    show as showAttempt,
    store as startAttempt,
} from '@/routes/quiz-attempts';
import type { QuizSummary } from '@/types';

export function QuizIntro({ quiz }: { quiz: QuizSummary }) {
    const { errors } = usePage().props as { errors: Record<string, string> };
    const hasFinishedAttempts = quiz.attempts.some(
        (attempt) => attempt.status !== 'in_progress',
    );

    return (
        <section className="grid gap-6 border p-4 md:p-6">
            {quiz.instructions && (
                <p className="text-sm whitespace-pre-line">
                    {quiz.instructions}
                </p>
            )}

            <dl className="grid grid-cols-2 gap-4 md:grid-cols-4">
                <Stat icon={<ListChecks />} label="Pertanyaan">
                    {quiz.questions_count}
                </Stat>
                <Stat icon={<Clock />} label="Batas waktu">
                    {quiz.time_limit_minutes
                        ? `${quiz.time_limit_minutes} menit`
                        : 'Tanpa batas'}
                </Stat>
                <Stat icon={<Target />} label="Nilai kelulusan">
                    {quiz.passing_score}%
                </Stat>
                <Stat icon={<RotateCcw />} label="Sisa kesempatan">
                    {quiz.remaining_attempts ?? 'Tanpa batas'}
                </Stat>
            </dl>

            {quiz.best_percentage !== null && (
                <div className="flex flex-wrap items-center gap-2 text-sm">
                    <Award className="size-4" />
                    Nilai terbaik:
                    <span className="font-semibold tabular-nums">
                        {quiz.best_percentage}%
                    </span>
                    {quiz.has_passed ? (
                        <Badge>Lulus</Badge>
                    ) : (
                        <Badge variant="outline">Belum lulus</Badge>
                    )}
                </div>
            )}

            <div className="grid gap-2">
                {quiz.in_progress_attempt_id ? (
                    <Button
                        className="w-fit"
                        nativeButton={false}
                        render={
                            <Link
                                href={showAttempt(quiz.in_progress_attempt_id)}
                            />
                        }
                    >
                        <PlayCircle />
                        Lanjutkan kuis
                    </Button>
                ) : quiz.can_attempt ? (
                    <Form {...startAttempt.form(quiz.id)}>
                        {({ processing }) => (
                            <Button type="submit" disabled={processing}>
                                <PlayCircle />
                                {hasFinishedAttempts
                                    ? 'Coba lagi'
                                    : 'Mulai kuis'}
                            </Button>
                        )}
                    </Form>
                ) : (
                    <p className="text-sm text-muted-foreground">
                        {quiz.remaining_attempts === 0
                            ? 'Anda tidak memiliki kesempatan tersisa untuk kuis ini.'
                            : 'Hanya peserta terdaftar yang dapat mengikuti kuis ini.'}
                    </p>
                )}
                {quiz.time_limit_minutes && !quiz.in_progress_attempt_id && (
                    <FieldDescription>
                        Penghitung waktu dimulai saat Anda menekan tombol dan
                        akan terus berjalan meskipun halaman ditutup.
                    </FieldDescription>
                )}
                <FieldError>{errors.quiz}</FieldError>
            </div>

            {quiz.attempts.length > 0 && (
                <div className="grid gap-2">
                    <h2 className="text-sm font-semibold">Riwayat percobaan</h2>
                    <div className="border">
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>#</TableHead>
                                    <TableHead>Waktu</TableHead>
                                    <TableHead>Nilai</TableHead>
                                    <TableHead>Status</TableHead>
                                    <TableHead className="text-right">
                                        <span className="sr-only">Aksi</span>
                                    </TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {quiz.attempts.map((attempt) => (
                                    <TableRow key={attempt.id}>
                                        <TableCell>
                                            {attempt.attempt_number}
                                        </TableCell>
                                        <TableCell className="text-muted-foreground">
                                            {formatDateTime(
                                                attempt.submitted_at ??
                                                    attempt.started_at,
                                            )}
                                        </TableCell>
                                        <TableCell className="tabular-nums">
                                            {attempt.percentage === null
                                                ? '-'
                                                : `${attempt.percentage}%`}
                                        </TableCell>
                                        <TableCell>
                                            {attempt.status ===
                                            'in_progress' ? (
                                                <Badge variant="outline">
                                                    {attempt.status_label}
                                                </Badge>
                                            ) : attempt.is_passed ? (
                                                <Badge>Passed</Badge>
                                            ) : (
                                                <Badge variant="secondary">
                                                    Failed
                                                </Badge>
                                            )}
                                        </TableCell>
                                        <TableCell className="text-right">
                                            <Button
                                                variant="ghost"
                                                size="sm"
                                                nativeButton={false}
                                                render={
                                                    <Link
                                                        href={showAttempt(
                                                            attempt.id,
                                                        )}
                                                    />
                                                }
                                            >
                                                {attempt.status ===
                                                'in_progress'
                                                    ? 'Continue'
                                                    : 'View results'}
                                            </Button>
                                        </TableCell>
                                    </TableRow>
                                ))}
                            </TableBody>
                        </Table>
                    </div>
                </div>
            )}
        </section>
    );
}

function Stat({
    icon,
    label,
    children,
}: {
    icon: ReactNode;
    label: string;
    children: ReactNode;
}) {
    return (
        <div className="grid gap-1">
            <dt className="flex items-center gap-1 text-xs text-muted-foreground [&_svg]:size-3.5">
                {icon}
                {label}
            </dt>
            <dd className="text-sm font-semibold">{children}</dd>
        </div>
    );
}
