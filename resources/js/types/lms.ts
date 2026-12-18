export type UserRole = 'admin' | 'instructor' | 'student';

export type CourseStatus = 'draft' | 'published' | 'archived';

export type CourseVisibility = 'public' | 'private';

export type CourseLevel = 'beginner' | 'intermediate' | 'advanced';

export type LessonType = 'video' | 'text' | 'file' | 'quiz' | 'assignment';

export type VideoProvider = 'youtube' | 'vimeo' | 'upload';

export type QuestionType =
    | 'single_choice'
    | 'multiple_choice'
    | 'true_false'
    | 'short_answer';

export type QuizAttemptStatus = 'in_progress' | 'submitted' | 'expired';

export type SubmissionType = 'file' | 'text' | 'both';

export type SubmissionStatus = 'submitted' | 'graded' | 'returned';

export type EnrollmentStatus = 'active' | 'completed' | 'dropped';

export type PaginationLink = {
    url: string | null;
    label: string;
    active: boolean;
};

/**
 * Shape of Laravel's LengthAwarePaginator when serialized to JSON.
 */
export type Paginated<T> = {
    data: T[];
    current_page: number;
    last_page: number;
    per_page: number;
    from: number | null;
    to: number | null;
    total: number;
    links: PaginationLink[];
    prev_page_url: string | null;
    next_page_url: string | null;
};

export type Option<T extends string = string> = {
    value: T;
    label: string;
};

export type Category = {
    id: number;
    name: string;
    slug: string;
    description: string | null;
    icon: string | null;
    courses_count?: number;
};

export type LessonAttachment = {
    id: number;
    name: string;
    mime_type: string;
    size: number;
    download_url: string;
};

export type Lesson = {
    id: number;
    section_id: number;
    title: string;
    type: LessonType;
    type_label: string;
    content: string | null;
    video_provider: VideoProvider | null;
    video_url: string | null;
    video_embed_url: string | null;
    has_video_file: boolean;
    video_stream_url: string | null;
    duration_minutes: number | null;
    is_preview: boolean;
    position: number;
    attachments?: LessonAttachment[];
    attachments_count?: number;
};

export type Section = {
    id: number;
    title: string;
    description: string | null;
    position: number;
    lessons?: Lesson[];
};

export type Course = {
    id: number;
    title: string;
    slug: string;
    summary: string | null;
    description: string | null;
    thumbnail_url: string | null;
    level: CourseLevel;
    level_label: string;
    language: string;
    status: CourseStatus;
    status_label: string;
    visibility: CourseVisibility;
    visibility_label: string;
    enroll_code: string;
    is_sequential: boolean;
    max_students: number | null;
    starts_at: string | null;
    ends_at: string | null;
    published_at: string | null;
    updated_at: string | null;
    category_id: number | null;
    category?: Category | null;
    instructor?: { id: number; name: string };
    sections?: Section[];
    sections_count?: number;
    lessons_count?: number;
};

export type CatalogLesson = {
    id: number;
    title: string;
    type: LessonType;
    type_label: string;
    duration_minutes: number | null;
    is_preview: boolean;
};

export type CatalogCourse = {
    id: number;
    title: string;
    slug: string;
    summary: string | null;
    description?: string | null;
    thumbnail_url: string | null;
    level: CourseLevel;
    level_label: string;
    language: string;
    visibility: CourseVisibility;
    is_sequential: boolean;
    starts_at: string | null;
    ends_at: string | null;
    category?: { name: string; slug: string } | null;
    instructor?: {
        id: number;
        name: string;
        avatar: string | null;
        bio: string | null;
    };
    lessons_count?: number;
    students_count?: number;
    reviews_count?: number;
    rating_average?: number | null;
    duration_minutes?: number;
    curriculum?: { id: number; title: string; lessons: CatalogLesson[] }[];
};

export type Enrollment = {
    id: number;
    status: EnrollmentStatus;
    status_label: string;
    progress_percent: number;
    enrolled_at: string;
    completed_at: string | null;
    is_manual: boolean;
    user?: { id: number; name: string; email: string; avatar: string | null };
    course?: CatalogCourse;
};

export type OutlineLesson = {
    id: number;
    title: string;
    type: LessonType;
    duration_minutes: number | null;
    is_preview: boolean;
    is_completed: boolean;
    is_locked: boolean;
};

export type OutlineSection = {
    id: number;
    title: string;
    lessons: OutlineLesson[];
};

export type LessonNavigationItem = {
    id: number;
    title: string;
    is_locked: boolean;
};

export type QuestionOption = {
    id: number;
    body: string;
    is_correct: boolean;
};

export type Question = {
    id: number;
    type: QuestionType;
    type_label: string;
    body: string;
    explanation: string | null;
    points: number;
    position: number;
    options?: QuestionOption[];
};

export type Quiz = {
    id: number;
    instructions: string | null;
    time_limit_minutes: number | null;
    max_attempts: number | null;
    passing_score: number;
    shuffle_questions: boolean;
    show_answers: boolean;
    is_required: boolean;
    has_attempts?: boolean;
    questions?: Question[];
};

export type QuizAttempt = {
    id: number;
    attempt_number: number;
    status: QuizAttemptStatus;
    status_label: string;
    started_at: string;
    expires_at: string | null;
    submitted_at: string | null;
    score: number | null;
    max_score: number | null;
    percentage: number | null;
    is_passed: boolean | null;
};

export type QuizSummary = {
    id: number;
    instructions: string | null;
    time_limit_minutes: number | null;
    max_attempts: number | null;
    passing_score: number;
    is_required: boolean;
    questions_count: number;
    attempts: QuizAttempt[];
    best_percentage: number | null;
    has_passed: boolean;
    in_progress_attempt_id: number | null;
    remaining_attempts: number | null;
    can_attempt: boolean;
};

export type AttemptQuestion = {
    id: number;
    type: QuestionType;
    body: string;
    points: number;
    options: { id: number; body: string }[];
};

export type AttemptAnswer = {
    selected_option_ids: number[];
    text_answer: string | null;
};

export type ReviewQuestion = {
    id: number;
    type: QuestionType;
    body: string;
    points: number;
    points_awarded: number;
    is_correct: boolean;
    selected_option_ids: number[];
    text_answer: string | null;
    explanation: string | null;
    options: { id: number; body: string; is_correct: boolean | null }[];
};

export type Assignment = {
    id: number;
    lesson_id: number;
    instructions: string | null;
    due_at: string | null;
    due_at_iso: string | null;
    is_past_due: boolean;
    max_score: number;
    submission_type: SubmissionType;
    submission_type_label: string;
    allowed_extensions: string[] | null;
    accepted_extensions: string[];
    max_file_size_kb: number;
    allow_late: boolean;
    submissions_count?: number;
    ungraded_count?: number;
};

export type Submission = {
    id: number;
    status: SubmissionStatus;
    status_label: string;
    is_late: boolean;
    submitted_at: string;
    text_content: string | null;
    file_name: string | null;
    file_url: string | null;
    score: number | null;
    feedback: string | null;
    graded_at: string | null;
    user?: { id: number; name: string; email: string; avatar: string | null };
};

export type AssignmentSummary = Assignment & {
    submission: Submission | null;
    can_submit: boolean;
    submit_blocked_reason: string | null;
};

export type GradebookCell = {
    percentage: number | null;
    label: string;
    state: 'graded' | 'pending' | 'missing';
};

export type Gradebook = {
    columns: {
        key: string;
        lesson_id: number;
        title: string;
        type: LessonType;
        max: number | null;
    }[];
    rows: {
        user: { id: number; name: string; email: string };
        status: string;
        progress: number;
        cells: Record<string, GradebookCell>;
        average: number | null;
    }[];
};

export type Announcement = {
    id: number;
    title: string;
    body: string;
    is_pinned: boolean;
    created_at: string;
    author?: { id: number; name: string; avatar: string | null };
};

export type DiscussionComment = {
    id: number;
    parent_id: number | null;
    body: string | null;
    is_deleted: boolean;
    is_pinned: boolean;
    created_at: string;
    author: {
        id: number;
        name: string;
        avatar: string | null;
        is_instructor: boolean;
    } | null;
    can_delete: boolean;
    can_pin: boolean;
    replies?: DiscussionComment[];
};

export type CourseReview = {
    id: number;
    rating: number;
    body: string | null;
    created_at: string;
    updated_at: string;
    user?: { id: number; name: string; avatar: string | null };
};

export type ReviewEligibility = {
    allowed: boolean;
    reason: string | null;
};

export type AppNotification = {
    id: string;
    kind:
        | 'enrollment'
        | 'announcement'
        | 'submission'
        | 'grade'
        | 'comment'
        | null;
    title: string;
    message: string;
    url: string;
    read_at: string | null;
    created_at: string;
};

export type NotificationsSummary = {
    unread_count: number;
    recent: AppNotification[];
};

export type StudentProgressSummary = {
    id: number;
    participant_id?: string | null;
    batch?: number | null;
    name: string;
    email: string;
    avatar: string | null;
    is_active: boolean;
    courses_count: number;
    completed_count: number;
    average_progress: number | null;
    last_activity_at: string | null;
};

export type BulkCreatedStudent = {
    id: number;
    participant_id: string;
    batch?: number | null;
    name: string;
    password: string;
    email: string | null;
    enrolled_course: string | null;
};

export type BulkCreatedPayload = {
    batch: number;
    count: number;
    students: BulkCreatedStudent[];
};

export type StudentCourseProgress = {
    id: number;
    status: EnrollmentStatus;
    status_label: string;
    progress_percent: number;
    enrolled_at: string;
    completed_at: string | null;
    last_activity_at: string | null;
    last_lesson_title: string | null;
    course: { id: number; title: string; slug: string; lessons_count: number };
};
