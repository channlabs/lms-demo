import { Form } from '@inertiajs/react';
import { ImageIcon } from 'lucide-react';
import { useState } from 'react';
import {
    store,
    update,
} from '@/actions/App/Http/Controllers/Instructor/CourseController';
import { DateTimePicker } from '@/components/lms/date-time-picker';
import { OptionSelect } from '@/components/lms/option-select';
import { RichTextEditor } from '@/components/lms/rich-text-editor';
import { SwitchField } from '@/components/lms/switch-field';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Field,
    FieldDescription,
    FieldError,
    FieldGroup,
    FieldLabel,
} from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import { Progress } from '@/components/ui/progress';
import { Textarea } from '@/components/ui/textarea';
import type { Category, Course, Option } from '@/types';

export type CourseFormOptions = {
    categories: Category[];
    levels: Option[];
    visibilities: Option[];
    languages: Option[];
};

type CourseFormProps = CourseFormOptions & {
    course?: Course;
};

export function CourseForm({
    course,
    categories,
    levels,
    visibilities,
    languages,
}: CourseFormProps) {
    const [thumbnailPreview, setThumbnailPreview] = useState<string | null>(
        course?.thumbnail_url ?? null,
    );
    const [removeThumbnail, setRemoveThumbnail] = useState(false);

    const categoryOptions = categories.map((category) => ({
        value: String(category.id),
        label: category.name,
    }));

    return (
        <Form
            {...(course ? update.form(course) : store.form())}
            options={{ preserveScroll: true }}
            className="grid gap-8 lg:grid-cols-3"
        >
            {({ errors, processing, progress }) => {
                const invalid = (key: string): true | undefined =>
                    Boolean(errors[key]) || undefined;

                return (
                    <>
                        <FieldGroup className="content-start lg:col-span-2">
                            <Field data-invalid={invalid('title')}>
                                <FieldLabel htmlFor="title">
                                    Judul kursus
                                </FieldLabel>
                                <Input
                                    id="title"
                                    name="title"
                                    defaultValue={course?.title}
                                    required
                                    maxLength={150}
                                    placeholder="cth. Dasar-Dasar Pemrograman Web"
                                    aria-invalid={invalid('title')}
                                />
                                <FieldError>{errors.title}</FieldError>
                            </Field>

                            <Field data-invalid={invalid('summary')}>
                                <FieldLabel htmlFor="summary">
                                    Ringkasan
                                </FieldLabel>
                                <Textarea
                                    id="summary"
                                    name="summary"
                                    defaultValue={course?.summary ?? ''}
                                    maxLength={300}
                                    rows={2}
                                    placeholder="Satu atau dua kalimat yang ditampilkan pada kartu katalog."
                                    aria-invalid={invalid('summary')}
                                />
                                <FieldError>{errors.summary}</FieldError>
                            </Field>

                            <Field data-invalid={invalid('description')}>
                                <FieldLabel htmlFor="description">
                                    Deskripsi
                                </FieldLabel>
                                <RichTextEditor
                                    id="description"
                                    name="description"
                                    defaultValue={course?.description}
                                    placeholder="Jelaskan apa yang akan dipelajari oleh peserta..."
                                    invalid={Boolean(errors.description)}
                                />
                                <FieldError>{errors.description}</FieldError>
                            </Field>

                            <div className="grid gap-4 sm:grid-cols-2">
                                <Field data-invalid={invalid('starts_at')}>
                                    <FieldLabel htmlFor="starts_at">
                                        Tanggal mulai
                                    </FieldLabel>
                                    <DateTimePicker
                                        id="starts_at"
                                        name="starts_at"
                                        defaultValue={course?.starts_at}
                                        placeholder="Opsional"
                                    />
                                    <FieldError>{errors.starts_at}</FieldError>
                                </Field>
                                <Field data-invalid={invalid('ends_at')}>
                                    <FieldLabel htmlFor="ends_at">
                                        Tanggal selesai
                                    </FieldLabel>
                                    <DateTimePicker
                                        id="ends_at"
                                        name="ends_at"
                                        defaultValue={course?.ends_at}
                                        placeholder="Opsional"
                                    />
                                    <FieldError>{errors.ends_at}</FieldError>
                                </Field>
                            </div>
                        </FieldGroup>

                        <FieldGroup className="content-start">
                            <Field data-invalid={invalid('thumbnail')}>
                                <FieldLabel htmlFor="thumbnail">
                                    Thumbnail
                                </FieldLabel>
                                <div className="flex aspect-video items-center justify-center overflow-hidden border bg-muted">
                                    {thumbnailPreview && !removeThumbnail ? (
                                        <img
                                            src={thumbnailPreview}
                                            alt="Pratinjau thumbnail"
                                            className="size-full object-cover"
                                        />
                                    ) : (
                                        <ImageIcon className="size-8 text-muted-foreground" />
                                    )}
                                </div>
                                <Input
                                    id="thumbnail"
                                    name="thumbnail"
                                    type="file"
                                    accept="image/jpeg,image/png,image/webp"
                                    aria-invalid={invalid('thumbnail')}
                                    onChange={(event) => {
                                        const file = event.target.files?.[0];
                                        setRemoveThumbnail(false);
                                        setThumbnailPreview(
                                            file
                                                ? URL.createObjectURL(file)
                                                : (course?.thumbnail_url ??
                                                      null),
                                        );
                                    }}
                                />
                                <FieldDescription>
                                    JPG, PNG, atau WEBP. Maks. 2 MB. Rasio
                                    aspek 16:9.
                                </FieldDescription>
                                {progress && (
                                    <Progress
                                        value={progress.percentage ?? 0}
                                    />
                                )}
                                <FieldError>{errors.thumbnail}</FieldError>
                            </Field>

                            {course?.thumbnail_url && (
                                <Field orientation="horizontal">
                                    <Checkbox
                                        id="remove_thumbnail"
                                        checked={removeThumbnail}
                                        onCheckedChange={(checked) =>
                                            setRemoveThumbnail(checked === true)
                                        }
                                    />
                                    <FieldLabel
                                        htmlFor="remove_thumbnail"
                                        className="font-normal"
                                    >
                                        Hapus thumbnail
                                    </FieldLabel>
                                    <input
                                        type="hidden"
                                        name="remove_thumbnail"
                                        value={removeThumbnail ? '1' : '0'}
                                    />
                                </Field>
                            )}

                            <Field data-invalid={invalid('category_id')}>
                                <FieldLabel htmlFor="category_id">
                                    Kategori
                                </FieldLabel>
                                <OptionSelect
                                    id="category_id"
                                    name="category_id"
                                    options={categoryOptions}
                                    defaultValue={
                                        course?.category_id
                                            ? String(course.category_id)
                                            : null
                                    }
                                    emptyLabel="Tanpa kategori"
                                    placeholder="Pilih kategori"
                                />
                                <FieldError>{errors.category_id}</FieldError>
                            </Field>

                            <div className="grid grid-cols-2 gap-4">
                                <Field data-invalid={invalid('level')}>
                                    <FieldLabel htmlFor="level">
                                        Tingkat kesulitan
                                    </FieldLabel>
                                    <OptionSelect
                                        id="level"
                                        name="level"
                                        options={levels}
                                        placeholder="Pilih tingkat kesulitan"
                                        defaultValue={
                                            course?.level ?? 'beginner'
                                        }
                                    />
                                    <FieldError>{errors.level}</FieldError>
                                </Field>
                                <Field data-invalid={invalid('language')}>
                                    <FieldLabel htmlFor="language">
                                        Bahasa
                                    </FieldLabel>
                                    <OptionSelect
                                        id="language"
                                        name="language"
                                        options={languages}
                                        placeholder="Pilih bahasa"
                                        defaultValue={course?.language ?? 'id'}
                                    />
                                    <FieldError>{errors.language}</FieldError>
                                </Field>
                            </div>

                            <Field data-invalid={invalid('visibility')}>
                                <FieldLabel htmlFor="visibility">
                                    Visibilitas
                                </FieldLabel>
                                <OptionSelect
                                    id="visibility"
                                    name="visibility"
                                    options={visibilities}
                                    placeholder="Pilih visibilitas"
                                    defaultValue={
                                        course?.visibility ?? 'public'
                                    }
                                />
                                <FieldDescription>
                                    Kursus privat hanya dapat diikuti
                                    menggunakan kode pendaftaran.
                                </FieldDescription>
                                <FieldError>{errors.visibility}</FieldError>
                            </Field>

                            <Field data-invalid={invalid('max_students')}>
                                <FieldLabel htmlFor="max_students">
                                    Batas peserta
                                </FieldLabel>
                                <Input
                                    id="max_students"
                                    name="max_students"
                                    type="number"
                                    min={1}
                                    defaultValue={course?.max_students ?? ''}
                                    placeholder="Tanpa batas"
                                    aria-invalid={invalid('max_students')}
                                />
                                <FieldError>{errors.max_students}</FieldError>
                            </Field>

                            <SwitchField
                                id="is_sequential"
                                name="is_sequential"
                                label="Progres berurutan"
                                description="Peserta harus menyelesaikan pelajaran sebelumnya untuk membuka pelajaran berikutnya."
                                defaultChecked={course?.is_sequential ?? false}
                            />
                            <FieldError>{errors.is_sequential}</FieldError>

                            <Button type="submit" disabled={processing}>
                                {course ? 'Simpan perubahan' : 'Buat kursus'}
                            </Button>
                        </FieldGroup>
                    </>
                );
            }}
        </Form>
    );
}
