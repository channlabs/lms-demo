export type TeachingStats = {
    courses: number;
    published_courses: number;
    students: number;
    new_enrollments: number;
    previous_enrollments: number;
    completion_rate: number | null;
    pending_grading: number;
    average_rating: number | null;
    reviews_count: number;
};

export type TopCourse = {
    id: number;
    title: string;
    students: number;
    average_progress: number;
};

export type PendingSubmission = {
    id: number;
    assignment_id: number;
    student: string;
    lesson_title: string;
    course_title: string;
    submitted_at: string;
    is_late: boolean;
};

export type TeachingDashboard = {
    stats: TeachingStats;
    enrollment_trend: { date: string; enrollments: number }[];
    top_courses: TopCourse[];
    pending_submissions: PendingSubmission[];
};

export type StudentStats = {
    in_progress: number;
    completed: number;
    lessons_completed: number;
    lessons_this_week: number;
    average_quiz_score: number | null;
    upcoming_deadlines: number;
};

export type ContinueLearningItem = {
    id: number;
    progress: number;
    lessons_count: number;
    last_lesson_title: string | null;
    course: { title: string; slug: string; thumbnail_url: string | null };
};

export type Deadline = {
    id: number;
    lesson_id: number;
    lesson_title: string;
    course_title: string;
    course_slug: string;
    due_at: string;
};

export type StudentDashboard = {
    stats: StudentStats;
    activity: { date: string; lessons: number }[];
    continue_learning: ContinueLearningItem[];
    deadlines: Deadline[];
};
