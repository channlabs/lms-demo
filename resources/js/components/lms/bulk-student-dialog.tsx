import { Form } from '@inertiajs/react';
import { Check, Copy, Download, KeyRound, Loader2, Sparkles, UserPlus } from 'lucide-react';
import { useState } from 'react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import {
    Field,
    FieldDescription,
    FieldError,
    FieldGroup,
    FieldLabel,
} from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import { RadioGroup, RadioGroupItem } from '@/components/ui/radio-group';
import { Textarea } from '@/components/ui/textarea';
import type { BulkCreatedPayload, BulkCreatedStudent, Option } from '@/types';

type Props = {
    courses: Option[];
    initialResult?: BulkCreatedPayload | null;
};

export function BulkStudentDialog({ courses, initialResult }: Props) {
    const [open, setOpen] = useState(false);
    const [resultModalOpen, setResultModalOpen] = useState(Boolean(initialResult));
    const [resultData, setResultData] = useState<BulkCreatedPayload | null>(initialResult ?? null);
    const [batch, setBatch] = useState('1');
    const [mode, setMode] = useState<'names' | 'count'>('names');
    const [copied, setCopied] = useState(false);

    // Format preview ID: DBI + 2-digit batch + 001
    const batchPadded = String(Math.max(1, Number(batch) || 1)).padStart(2, '0');
    const previewStartId = `DBI${batchPadded}001`;

    function copyCredentials(students: BulkCreatedStudent[]) {
        const text = students
            .map(
                (s, i) =>
                    `${i + 1}. ID: ${s.participant_id} | Nama: ${s.name} | Password: ${s.password}${s.enrolled_course ? ` | Kursus: ${s.enrolled_course}` : ''}`,
            )
            .join('\n');

        navigator.clipboard.writeText(text);
        setCopied(true);
        setTimeout(() => setCopied(false), 2000);
    }

    function downloadCsv(students: BulkCreatedStudent[], batchNum: number) {
        const header = 'No,ID Peserta (Login),Nama,Kata Sandi,Email Fallback,Kursus\n';
        const rows = students
            .map(
                (s, i) =>
                    `"${i + 1}","${s.participant_id}","${s.name.replace(/"/g, '""')}","${s.password}","${s.email ?? ''}","${s.enrolled_course ?? ''}"`,
            )
            .join('\n');

        const blob = new Blob([header + rows], { type: 'text/csv;charset=utf-8;' });
        const url = URL.createObjectURL(blob);
        const link = document.createElement('a');
        link.setAttribute('href', url);
        link.setAttribute('download', `peserta_batch_${batchPadded}_kredensial.csv`);
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
    }

    return (
        <>
            <Dialog open={open} onOpenChange={setOpen}>
                <DialogTrigger
                    render={
                        <Button className="gap-2">
                            <UserPlus className="size-4" />
                            Tambah Peserta Masal
                        </Button>
                    }
                />
                <DialogContent className="max-h-[90vh] overflow-y-auto sm:max-w-lg">
                    <DialogHeader>
                        <DialogTitle className="flex items-center gap-2">
                            <Sparkles className="size-5 text-primary" />
                            Tambah Peserta Masal
                        </DialogTitle>
                        <DialogDescription>
                            Buat banyak akun peserta sekaligus. ID Peserta (misal{' '}
                            <code className="rounded bg-muted px-1.5 py-0.5 text-xs font-semibold text-foreground">
                                {previewStartId}
                            </code>
                            ) akan otomatis ter-generate dan digunakan sebagai username untuk masuk.
                        </DialogDescription>
                    </DialogHeader>

                    <Form
                        action="/instructor/students/bulk"
                        method="post"
                        onSuccess={(page) => {
                            setOpen(false);
                            const flash = (page.props as { bulk_created?: BulkCreatedPayload })?.bulk_created;
                            if (flash) {
                                setResultData(flash);
                                setResultModalOpen(true);
                            }
                        }}
                    >
                        {({ processing, errors }) => (
                            <FieldGroup className="gap-4">
                                <div className="grid grid-cols-2 gap-3">
                                    <Field data-invalid={Boolean(errors.batch) || undefined}>
                                        <FieldLabel htmlFor="batch">Nomor Batch</FieldLabel>
                                        <Input
                                            id="batch"
                                            name="batch"
                                            type="number"
                                            min={1}
                                            max={99}
                                            value={batch}
                                            onChange={(e) => setBatch(e.target.value)}
                                            required
                                        />
                                        <FieldDescription>Contoh: 1 (menjadi 01)</FieldDescription>
                                        <FieldError>{errors.batch}</FieldError>
                                    </Field>

                                    <div className="flex flex-col justify-center rounded-lg border bg-muted/40 p-3 text-xs">
                                        <span className="font-semibold text-muted-foreground">Format ID Tergenerate:</span>
                                        <span className="mt-1 font-mono text-sm font-bold text-primary">
                                            DBI{batchPadded}001
                                        </span>
                                        <span className="text-[11px] text-muted-foreground">
                                            DBI + Batch (2 digit) + Urut (3 digit)
                                        </span>
                                    </div>
                                </div>

                                <Field>
                                    <FieldLabel>Metode Input</FieldLabel>
                                    <RadioGroup
                                        name="mode"
                                        value={mode}
                                        onValueChange={(val) => setMode(val as 'names' | 'count')}
                                        className="grid grid-cols-2 gap-2"
                                    >
                                        <label className="flex cursor-pointer items-center gap-2 rounded-md border p-2.5 text-sm hover:bg-muted/50">
                                            <RadioGroupItem value="names" id="mode-names" />
                                            <span>Daftar Nama Peserta</span>
                                        </label>
                                        <label className="flex cursor-pointer items-center gap-2 rounded-md border p-2.5 text-sm hover:bg-muted/50">
                                            <RadioGroupItem value="count" id="mode-count" />
                                            <span>Jumlah Akun Otomatis</span>
                                        </label>
                                    </RadioGroup>
                                </Field>

                                {mode === 'names' ? (
                                    <Field data-invalid={Boolean(errors.names) || undefined}>
                                        <FieldLabel htmlFor="names">Daftar Nama Peserta (1 baris per nama)</FieldLabel>
                                        <Textarea
                                            id="names"
                                            name="names"
                                            rows={5}
                                            placeholder={"Budi Santoso\nSiti Rahmawati\nAhmad Fauzi\nDewi Lestari"}
                                            required={mode === 'names'}
                                        />
                                        <FieldDescription>
                                            Setiap baris nama akan dibuatkan 1 akun dengan ID Peserta otomatis berurutan.
                                        </FieldDescription>
                                        <FieldError>{errors.names}</FieldError>
                                    </Field>
                                ) : (
                                    <Field data-invalid={Boolean(errors.count) || undefined}>
                                        <FieldLabel htmlFor="count">Jumlah Akun yang Ingin Dibuat</FieldLabel>
                                        <Input
                                            id="count"
                                            name="count"
                                            type="number"
                                            min={1}
                                            max={500}
                                            defaultValue={10}
                                            required={mode === 'count'}
                                        />
                                        <FieldDescription>
                                            Akun akan diberi nama &quot;Peserta DBI{batchPadded}001&quot;, dst. (nama dapat diubah nanti oleh peserta).
                                        </FieldDescription>
                                        <FieldError>{errors.count}</FieldError>
                                    </Field>
                                )}

                                <Field data-invalid={Boolean(errors.password) || undefined}>
                                    <FieldLabel htmlFor="password">Kata Sandi Default</FieldLabel>
                                    <Input
                                        id="password"
                                        name="password"
                                        type="text"
                                        defaultValue="password123"
                                        placeholder="password123"
                                    />
                                    <FieldDescription>
                                        Kata sandi awal untuk semua akun ini. Peserta dapat menggantinya setelah masuk.
                                    </FieldDescription>
                                    <FieldError>{errors.password}</FieldError>
                                </Field>

                                {courses.length > 0 && (
                                    <Field data-invalid={Boolean(errors.course_id) || undefined}>
                                        <FieldLabel htmlFor="course_id">Daftarkan Langsung ke Kursus (Opsional)</FieldLabel>
                                        <select
                                            id="course_id"
                                            name="course_id"
                                            className="flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs transition-colors file:border-0 file:bg-transparent file:text-sm file:font-medium placeholder:text-muted-foreground focus-visible:outline-hidden focus-visible:ring-1 focus-visible:ring-ring disabled:cursor-not-allowed disabled:opacity-50"
                                        >
                                            <option value="">-- Tidak langsung didaftarkan --</option>
                                            {courses.map((course) => (
                                                <option key={course.value} value={course.value}>
                                                    {course.label}
                                                </option>
                                            ))}
                                        </select>
                                        <FieldDescription>
                                            Peserta yang dibuat akan langsung memiliki akses ke kursus yang dipilih.
                                        </FieldDescription>
                                        <FieldError>{errors.course_id}</FieldError>
                                    </Field>
                                )}

                                <DialogFooter className="mt-2">
                                    <DialogClose
                                        render={
                                            <Button type="button" variant="outline">
                                                Batal
                                            </Button>
                                        }
                                    />
                                    <Button type="submit" disabled={processing} className="gap-2">
                                        {processing && <Loader2 className="size-4 animate-spin" />}
                                        Buat Akun Peserta
                                    </Button>
                                </DialogFooter>
                            </FieldGroup>
                        )}
                    </Form>
                </DialogContent>
            </Dialog>

            {/* Modal Hasil Pembuatan Akun Masal */}
            {resultData && (
                <Dialog open={resultModalOpen} onOpenChange={setResultModalOpen}>
                    <DialogContent className="max-h-[90vh] overflow-y-auto sm:max-w-2xl">
                        <DialogHeader>
                            <DialogTitle className="flex items-center gap-2 text-green-600 dark:text-green-500">
                                <KeyRound className="size-5" />
                                {resultData.students.length} Akun Peserta Berhasil Dibuat!
                            </DialogTitle>
                            <DialogDescription>
                                Simpan atau bagikan kredensial login berikut kepada para peserta. Peserta dapat masuk menggunakan{' '}
                                <strong>ID Peserta</strong> mereka dan kata sandi yang telah ditentukan.
                            </DialogDescription>
                        </DialogHeader>

                        <div className="flex flex-wrap items-center justify-between gap-2 border-y py-2">
                            <Badge variant="secondary" className="font-mono">
                                Batch {String(resultData.batch).padStart(2, '0')} · Total {resultData.students.length} Peserta
                            </Badge>
                            <div className="flex gap-2">
                                <Button
                                    type="button"
                                    size="sm"
                                    variant="outline"
                                    onClick={() => copyCredentials(resultData.students)}
                                    className="gap-1.5 text-xs"
                                >
                                    {copied ? <Check className="size-3.5 text-green-600" /> : <Copy className="size-3.5" />}
                                    {copied ? 'Tersalin!' : 'Salin Semua'}
                                </Button>
                                <Button
                                    type="button"
                                    size="sm"
                                    variant="outline"
                                    onClick={() => downloadCsv(resultData.students, resultData.batch)}
                                    className="gap-1.5 text-xs"
                                >
                                    <Download className="size-3.5" />
                                    Unduh CSV
                                </Button>
                            </div>
                        </div>

                        <div className="max-h-72 overflow-y-auto rounded-md border text-sm">
                            <table className="w-full text-left">
                                <thead className="sticky top-0 bg-muted/80 text-xs font-semibold backdrop-blur-xs">
                                    <tr>
                                        <th className="p-2.5">No</th>
                                        <th className="p-2.5">ID Peserta (Login)</th>
                                        <th className="p-2.5">Nama</th>
                                        <th className="p-2.5">Kata Sandi</th>
                                        {resultData.students.some((s) => s.enrolled_course) && (
                                            <th className="p-2.5">Kursus</th>
                                        )}
                                    </tr>
                                </thead>
                                <tbody className="divide-y font-mono text-xs">
                                    {resultData.students.map((student, idx) => (
                                        <tr key={student.id} className="hover:bg-muted/40 font-sans">
                                            <td className="p-2.5 text-muted-foreground">{idx + 1}</td>
                                            <td className="p-2.5 font-mono font-bold text-primary">
                                                {student.participant_id}
                                            </td>
                                            <td className="p-2.5 font-medium">{student.name}</td>
                                            <td className="p-2.5 font-mono text-muted-foreground">{student.password}</td>
                                            {resultData.students.some((s) => s.enrolled_course) && (
                                                <td className="p-2.5 text-xs text-muted-foreground">
                                                    {student.enrolled_course ?? '—'}
                                                </td>
                                            )}
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>

                        <DialogFooter>
                            <Button onClick={() => setResultModalOpen(false)}>Selesai</Button>
                        </DialogFooter>
                    </DialogContent>
                </Dialog>
            )}
        </>
    );
}
