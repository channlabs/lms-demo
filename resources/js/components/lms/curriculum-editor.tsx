import type { DragEndEvent } from '@dnd-kit/core';
import {
    closestCenter,
    DndContext,
    KeyboardSensor,
    PointerSensor,
    useSensor,
    useSensors,
} from '@dnd-kit/core';
import {
    arrayMove,
    SortableContext,
    sortableKeyboardCoordinates,
    useSortable,
    verticalListSortingStrategy,
} from '@dnd-kit/sortable';
import { CSS } from '@dnd-kit/utilities';
import { Form, Link, router } from '@inertiajs/react';
import {
    ArrowRightLeft,
    Eye,
    GripVertical,
    Layers,
    Paperclip,
    Pencil,
    Plus,
    Trash2,
} from 'lucide-react';
import type { ReactNode } from 'react';
import { useState } from 'react';
import { update as saveOrder } from '@/actions/App/Http/Controllers/Instructor/CurriculumController';
import {
    destroy as destroyLesson,
    edit as editLesson,
    store as storeLesson,
} from '@/actions/App/Http/Controllers/Instructor/LessonController';
import {
    destroy as destroySection,
    store as storeSection,
    update as updateSection,
} from '@/actions/App/Http/Controllers/Instructor/SectionController';
import { ConfirmDialog } from '@/components/lms/confirm-dialog';
import { EmptyState } from '@/components/lms/empty-state';
import { LessonTypeIcon } from '@/components/lms/lesson-type-icon';
import { OptionSelect } from '@/components/lms/option-select';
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
} from '@/components/ui/dialog';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuGroup,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import {
    Field,
    FieldError,
    FieldGroup,
    FieldLabel,
} from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import { cn } from '@/lib/utils';
import type { Course, Lesson, Option, Section } from '@/types';

type EditableSection = Section & { lessons: Lesson[] };

type SectionDialogState =
    | { mode: 'create' }
    | { mode: 'edit'; section: EditableSection }
    | { mode: 'lesson'; section: EditableSection }
    | null;

type CurriculumEditorProps = {
    course: Course;
    lessonTypes: Option[];
};

export function CurriculumEditor({
    course,
    lessonTypes,
}: CurriculumEditorProps) {
    const [sections, setSections] = useState<EditableSection[]>(() =>
        (course.sections ?? []).map((section) => ({
            ...section,
            lessons: section.lessons ?? [],
        })),
    );
    const [dialog, setDialog] = useState<SectionDialogState>(null);

    const sensors = useSensors(
        useSensor(PointerSensor, { activationConstraint: { distance: 4 } }),
        useSensor(KeyboardSensor, {
            coordinateGetter: sortableKeyboardCoordinates,
        }),
    );

    function persist(next: EditableSection[]): void {
        setSections(next);

        router.visit(saveOrder(course), {
            data: {
                sections: next.map((section) => ({
                    id: section.id,
                    lessons: section.lessons.map((lesson) => lesson.id),
                })),
            },
            preserveScroll: true,
            preserveState: true,
        });
    }

    function reorderSections({ active, over }: DragEndEvent): void {
        if (!over || active.id === over.id) {
            return;
        }

        const from = sections.findIndex((s) => `section-${s.id}` === active.id);
        const to = sections.findIndex((s) => `section-${s.id}` === over.id);
        persist(arrayMove(sections, from, to));
    }

    function reorderLessons(sectionId: number, event: DragEndEvent): void {
        const { active, over } = event;

        if (!over || active.id === over.id) {
            return;
        }

        persist(
            sections.map((section) => {
                if (section.id !== sectionId) {
                    return section;
                }

                const from = section.lessons.findIndex(
                    (l) => l.id === active.id,
                );
                const to = section.lessons.findIndex((l) => l.id === over.id);

                return {
                    ...section,
                    lessons: arrayMove(section.lessons, from, to),
                };
            }),
        );
    }

    function moveLesson(lesson: Lesson, targetSectionId: number): void {
        persist(
            sections.map((section) => {
                const lessons = section.lessons.filter(
                    (l) => l.id !== lesson.id,
                );

                return section.id === targetSectionId
                    ? {
                          ...section,
                          lessons: [
                              ...lessons,
                              { ...lesson, section_id: targetSectionId },
                          ],
                      }
                    : { ...section, lessons };
            }),
        );
    }

    return (
        <div className="grid gap-4">
            <div className="flex flex-wrap items-center justify-between gap-2">
                <p className="text-sm text-muted-foreground">
                    Drag <GripVertical className="inline size-3.5" /> to reorder
                    sections and lessons.
                </p>
                <Button onClick={() => setDialog({ mode: 'create' })}>
                    <Plus />
                    Add section
                </Button>
            </div>

            {sections.length === 0 ? (
                <EmptyState
                    icon={Layers}
                    title="The curriculum is empty"
                    description="Start by adding a section, then fill it with lessons."
                    className="border"
                />
            ) : (
                <DndContext
                    sensors={sensors}
                    collisionDetection={closestCenter}
                    onDragEnd={reorderSections}
                >
                    <SortableContext
                        items={sections.map((s) => `section-${s.id}`)}
                        strategy={verticalListSortingStrategy}
                    >
                        {sections.map((section, index) => (
                            <SortableItem
                                key={section.id}
                                id={`section-${section.id}`}
                                className="border bg-card"
                            >
                                {(handle) => (
                                    <SectionCard
                                        number={index + 1}
                                        section={section}
                                        sections={sections}
                                        handle={handle}
                                        sensors={sensors}
                                        onEdit={() =>
                                            setDialog({ mode: 'edit', section })
                                        }
                                        onAddLesson={() =>
                                            setDialog({
                                                mode: 'lesson',
                                                section,
                                            })
                                        }
                                        onReorderLessons={(event) =>
                                            reorderLessons(section.id, event)
                                        }
                                        onMoveLesson={moveLesson}
                                    />
                                )}
                            </SortableItem>
                        ))}
                    </SortableContext>
                </DndContext>
            )}

            <SectionFormDialog
                key={
                    dialog?.mode === 'edit'
                        ? `edit-${dialog.section.id}`
                        : 'new'
                }
                course={course}
                section={dialog?.mode === 'edit' ? dialog.section : null}
                open={dialog?.mode === 'create' || dialog?.mode === 'edit'}
                onOpenChange={(open) => !open && setDialog(null)}
            />

            <LessonCreateDialog
                key={dialog?.mode === 'lesson' ? dialog.section.id : 'none'}
                section={dialog?.mode === 'lesson' ? dialog.section : null}
                lessonTypes={lessonTypes}
                onOpenChange={(open) => !open && setDialog(null)}
            />
        </div>
    );
}

type DragHandle = {
    attributes: ReturnType<typeof useSortable>['attributes'];
    listeners: ReturnType<typeof useSortable>['listeners'];
};

function SortableItem({
    id,
    className,
    children,
}: {
    id: string | number;
    className?: string;
    children: (handle: DragHandle) => ReactNode;
}) {
    const {
        attributes,
        listeners,
        setNodeRef,
        transform,
        transition,
        isDragging,
    } = useSortable({ id });

    return (
        <div
            ref={setNodeRef}
            style={{
                transform: CSS.Translate.toString(transform),
                transition,
            }}
            className={cn(className, isDragging && 'relative z-10 shadow-lg')}
        >
            {children({ attributes, listeners })}
        </div>
    );
}

function HandleButton({
    handle,
    label,
}: {
    handle: DragHandle;
    label: string;
}) {
    return (
        <button
            type="button"
            aria-label={label}
            className="cursor-grab touch-none p-1 text-muted-foreground hover:text-foreground active:cursor-grabbing"
            {...handle.attributes}
            {...handle.listeners}
        >
            <GripVertical className="size-4" />
        </button>
    );
}

function SectionCard({
    number,
    section,
    sections,
    handle,
    sensors,
    onEdit,
    onAddLesson,
    onReorderLessons,
    onMoveLesson,
}: {
    number: number;
    section: EditableSection;
    sections: EditableSection[];
    handle: DragHandle;
    sensors: ReturnType<typeof useSensors>;
    onEdit: () => void;
    onAddLesson: () => void;
    onReorderLessons: (event: DragEndEvent) => void;
    onMoveLesson: (lesson: Lesson, targetSectionId: number) => void;
}) {
    return (
        <div>
            <div className="flex items-center gap-2 border-b bg-muted/40 px-2 py-2">
                <HandleButton
                    handle={handle}
                    label={`Move section ${number}`}
                />
                <div className="min-w-0 flex-1">
                    <p className="truncate text-sm font-semibold">
                        Section {number}: {section.title}
                    </p>
                    {section.description && (
                        <p className="truncate text-xs text-muted-foreground">
                            {section.description}
                        </p>
                    )}
                </div>
                <Button
                    variant="ghost"
                    size="icon-sm"
                    aria-label="Edit section"
                    onClick={onEdit}
                >
                    <Pencil />
                </Button>
                <ConfirmDialog
                    trigger={
                        <Button
                            variant="ghost"
                            size="icon-sm"
                            aria-label="Delete section"
                        />
                    }
                    triggerLabel={<Trash2 />}
                    title="Delete section?"
                    description={`Section "${section.title}" along with its ${section.lessons.length} ${section.lessons.length === 1 ? 'lesson' : 'lessons'} and their attachments will be permanently deleted.`}
                    confirmLabel="Delete"
                    onConfirm={(finish) =>
                        router.visit(destroySection(section), {
                            preserveScroll: true,
                            onFinish: finish,
                        })
                    }
                />
            </div>

            <DndContext
                sensors={sensors}
                collisionDetection={closestCenter}
                onDragEnd={onReorderLessons}
            >
                <SortableContext
                    items={section.lessons.map((lesson) => lesson.id)}
                    strategy={verticalListSortingStrategy}
                >
                    <div className="divide-y">
                        {section.lessons.map((lesson) => (
                            <SortableItem
                                key={lesson.id}
                                id={lesson.id}
                                className="bg-card"
                            >
                                {(lessonHandle) => (
                                    <LessonRow
                                        lesson={lesson}
                                        handle={lessonHandle}
                                        otherSections={sections.filter(
                                            (s) => s.id !== section.id,
                                        )}
                                        onMove={onMoveLesson}
                                    />
                                )}
                            </SortableItem>
                        ))}
                    </div>
                </SortableContext>
            </DndContext>

            <div className="p-2">
                <Button variant="ghost" size="sm" onClick={onAddLesson}>
                    <Plus />
                    Add lesson
                </Button>
            </div>
        </div>
    );
}

function LessonRow({
    lesson,
    handle,
    otherSections,
    onMove,
}: {
    lesson: Lesson;
    handle: DragHandle;
    otherSections: EditableSection[];
    onMove: (lesson: Lesson, targetSectionId: number) => void;
}) {
    return (
        <div className="flex items-center gap-2 px-2 py-2">
            <HandleButton handle={handle} label={`Move ${lesson.title}`} />
            <LessonTypeIcon
                type={lesson.type}
                className="size-4 shrink-0 text-muted-foreground"
            />
            <Link
                href={editLesson(lesson)}
                className="min-w-0 flex-1 truncate text-sm hover:underline"
            >
                {lesson.title}
            </Link>
            <div className="hidden items-center gap-1 sm:flex">
                <Badge variant="outline">{lesson.type_label}</Badge>
                {lesson.is_preview && (
                    <Badge variant="secondary">
                        <Eye />
                        Preview
                    </Badge>
                )}
                {(lesson.attachments_count ?? 0) > 0 && (
                    <Badge variant="secondary">
                        <Paperclip />
                        {lesson.attachments_count}
                    </Badge>
                )}
                {lesson.duration_minutes && (
                    <span className="px-1 text-xs text-muted-foreground">
                        {lesson.duration_minutes} min
                    </span>
                )}
            </div>

            {otherSections.length > 0 && (
                <DropdownMenu>
                    <DropdownMenuTrigger
                        render={
                            <Button
                                variant="ghost"
                                size="icon-sm"
                                aria-label="Move to another section"
                            />
                        }
                    >
                        <ArrowRightLeft />
                    </DropdownMenuTrigger>
                    <DropdownMenuContent align="end" className="w-56">
                        <DropdownMenuGroup>
                            <DropdownMenuLabel>
                                Move to section
                            </DropdownMenuLabel>
                            {otherSections.map((section) => (
                                <DropdownMenuItem
                                    key={section.id}
                                    onClick={() => onMove(lesson, section.id)}
                                >
                                    <span className="truncate">
                                        {section.title}
                                    </span>
                                </DropdownMenuItem>
                            ))}
                        </DropdownMenuGroup>
                    </DropdownMenuContent>
                </DropdownMenu>
            )}

            <Button
                variant="ghost"
                size="icon-sm"
                aria-label="Edit lesson"
                nativeButton={false}
                render={<Link href={editLesson(lesson)} />}
            >
                <Pencil />
            </Button>
            <ConfirmDialog
                trigger={
                    <Button
                        variant="ghost"
                        size="icon-sm"
                        aria-label="Delete lesson"
                    />
                }
                triggerLabel={<Trash2 />}
                title="Delete lesson?"
                description={`"${lesson.title}" and its attachments will be permanently deleted.`}
                confirmLabel="Delete"
                onConfirm={(finish) =>
                    router.visit(destroyLesson(lesson), {
                        preserveScroll: true,
                        onFinish: finish,
                    })
                }
            />
        </div>
    );
}

function SectionFormDialog({
    course,
    section,
    open,
    onOpenChange,
}: {
    course: Course;
    section: EditableSection | null;
    open: boolean;
    onOpenChange: (open: boolean) => void;
}) {
    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>
                        {section ? 'Edit section' : 'Add section'}
                    </DialogTitle>
                    <DialogDescription>
                        Sections group related lessons together.
                    </DialogDescription>
                </DialogHeader>
                <Form
                    {...(section
                        ? updateSection.form(section)
                        : storeSection.form(course))}
                    options={{ preserveScroll: true }}
                    onSuccess={() => onOpenChange(false)}
                    className="grid gap-6"
                >
                    {({ errors, processing }) => (
                        <>
                            <FieldGroup>
                                <Field
                                    data-invalid={
                                        Boolean(errors.title) || undefined
                                    }
                                >
                                    <FieldLabel htmlFor="section-title">
                                        Section title
                                    </FieldLabel>
                                    <Input
                                        id="section-title"
                                        name="title"
                                        defaultValue={section?.title}
                                        placeholder="e.g. Getting started"
                                        required
                                        autoFocus
                                        aria-invalid={
                                            Boolean(errors.title) || undefined
                                        }
                                    />
                                    <FieldError>{errors.title}</FieldError>
                                </Field>
                                <Field
                                    data-invalid={
                                        Boolean(errors.description) || undefined
                                    }
                                >
                                    <FieldLabel htmlFor="section-description">
                                        Description (optional)
                                    </FieldLabel>
                                    <Textarea
                                        id="section-description"
                                        name="description"
                                        defaultValue={
                                            section?.description ?? ''
                                        }
                                        rows={2}
                                        placeholder="Briefly describe what this section covers"
                                        aria-invalid={
                                            Boolean(errors.description) ||
                                            undefined
                                        }
                                    />
                                    <FieldError>
                                        {errors.description}
                                    </FieldError>
                                </Field>
                            </FieldGroup>
                            <DialogFooter>
                                <DialogClose
                                    render={<Button variant="outline" />}
                                >
                                    Cancel
                                </DialogClose>
                                <Button type="submit" disabled={processing}>
                                    Save
                                </Button>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}

function LessonCreateDialog({
    section,
    lessonTypes,
    onOpenChange,
}: {
    section: EditableSection | null;
    lessonTypes: Option[];
    onOpenChange: (open: boolean) => void;
}) {
    return (
        <Dialog open={section !== null} onOpenChange={onOpenChange}>
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Add lesson</DialogTitle>
                    <DialogDescription>
                        {section
                            ? `The lesson is added to the end of section "${section.title}". You can fill in its content on the next page.`
                            : null}
                    </DialogDescription>
                </DialogHeader>
                {section && (
                    <Form {...storeLesson.form(section)} className="grid gap-6">
                        {({ errors, processing }) => (
                            <>
                                <FieldGroup>
                                    <Field
                                        data-invalid={
                                            Boolean(errors.title) || undefined
                                        }
                                    >
                                        <FieldLabel htmlFor="lesson-title">
                                            Lesson title
                                        </FieldLabel>
                                        <Input
                                            id="lesson-title"
                                            name="title"
                                            placeholder="e.g. Introduction to HTML"
                                            required
                                            autoFocus
                                            aria-invalid={
                                                Boolean(errors.title) ||
                                                undefined
                                            }
                                        />
                                        <FieldError>{errors.title}</FieldError>
                                    </Field>
                                    <Field
                                        data-invalid={
                                            Boolean(errors.type) || undefined
                                        }
                                    >
                                        <FieldLabel htmlFor="lesson-type">
                                            Type
                                        </FieldLabel>
                                        <OptionSelect
                                            id="lesson-type"
                                            name="type"
                                            options={lessonTypes}
                                            placeholder="Select a lesson type"
                                            defaultValue={lessonTypes[0]?.value}
                                        />
                                        <FieldError>{errors.type}</FieldError>
                                    </Field>
                                </FieldGroup>
                                <DialogFooter>
                                    <DialogClose
                                        render={<Button variant="outline" />}
                                    >
                                        Cancel
                                    </DialogClose>
                                    <Button type="submit" disabled={processing}>
                                        Continue to lesson content
                                    </Button>
                                </DialogFooter>
                            </>
                        )}
                    </Form>
                )}
            </DialogContent>
        </Dialog>
    );
}
