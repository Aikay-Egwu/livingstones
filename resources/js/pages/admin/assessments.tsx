import { Head, router, useForm, usePage } from '@inertiajs/react';
import {
    ArrowDown,
    ArrowUp,
    Eye,
    EyeOff,
    Pencil,
    Plus,
    Trash2,
    X,
} from 'lucide-react';
import { useState } from 'react';

import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';

/** Supported question kinds, mirroring the backend enum. */
type QuestionType = 'multiple_choice' | 'short_answer' | 'file_upload';

/** A multiple choice answer set with the index of the correct choice. */
type QuestionOptions = { choices: string[]; correct: number };

/** A question within an assessment. */
type Question = {
    id: number;
    type: QuestionType;
    prompt: string;
    points: number;
    sort_order: number;
    options: QuestionOptions | null;
    max_file_kb: number | null;
    accepted_types: string | null;
};

/** An assessment with its ordered questions. */
type Assessment = {
    id: number;
    teaching_id: number;
    teaching_title: string | null;
    title: string;
    instructions: string | null;
    due_at: string | null;
    is_published: boolean;
    total_points: number;
    questions: Question[];
};

/** A teaching an assessment can be attached to. */
type TeachingOption = { id: number; title: string };

/** A selectable question type and its label. */
type QuestionTypeOption = { value: QuestionType; label: string };

type PageProps = {
    assessments: Assessment[];
    teachings: TeachingOption[];
    questionTypes: QuestionTypeOption[];
};

/** Fields backing the assessment create / edit form. */
type AssessmentFormFields = {
    teaching_id: string;
    title: string;
    instructions: string;
    due_at: string;
    is_published: boolean;
};

/** The Inertia form instance used by the assessment dialog. */
type AssessmentForm = ReturnType<typeof useForm<AssessmentFormFields>>;

/** Fields backing the question builder form. */
type QuestionFormFields = {
    type: QuestionType;
    prompt: string;
    points: string;
    choices: string[];
    correct: number;
    max_file_kb: string;
    accepted_types: string;
};

/** The Inertia form instance used by the question dialog. */
type QuestionForm = ReturnType<typeof useForm<QuestionFormFields>>;

/** Manage assessments and build their questions. */
export default function AdminAssessments() {
    const { assessments, teachings, questionTypes } =
        usePage<PageProps>().props;

    const [open, setOpen] = useState(false);
    const [editing, setEditing] = useState<Assessment | null>(null);

    const form = useForm({
        teaching_id: '',
        title: '',
        instructions: '',
        due_at: '',
        is_published: false,
    });

    /** Open the dialog primed with a blank assessment. */
    function openCreate() {
        setEditing(null);
        form.setData({
            teaching_id: teachings[0] ? String(teachings[0].id) : '',
            title: '',
            instructions: '',
            due_at: '',
            is_published: false,
        });
        form.clearErrors();
        setOpen(true);
    }

    /** Open the dialog primed with an existing assessment. */
    function openEdit(assessment: Assessment) {
        setEditing(assessment);
        form.setData({
            teaching_id: String(assessment.teaching_id),
            title: assessment.title,
            instructions: assessment.instructions ?? '',
            due_at: assessment.due_at ? assessment.due_at.slice(0, 10) : '',
            is_published: assessment.is_published,
        });
        form.clearErrors();
        setOpen(true);
    }

    /** Create or update the assessment, closing the dialog on success. */
    function submit(event: React.FormEvent) {
        event.preventDefault();

        const options = {
            preserveScroll: true,
            onSuccess: () => setOpen(false),
        };

        if (editing) {
            form.patch(`/admin/assessments/${editing.id}`, options);
        } else {
            form.post('/admin/assessments', options);
        }
    }

    /** Delete an assessment after confirmation. */
    function remove(assessment: Assessment) {
        if (!confirm(`Delete “${assessment.title}” and its questions?`)) {
            return;
        }

        router.delete(`/admin/assessments/${assessment.id}`, {
            preserveScroll: true,
        });
    }

    /** Toggle an assessment's published state. */
    function togglePublished(assessment: Assessment) {
        router.patch(
            `/admin/assessments/${assessment.id}`,
            {
                title: assessment.title,
                instructions: assessment.instructions ?? '',
                due_at: assessment.due_at ? assessment.due_at.slice(0, 10) : '',
                is_published: !assessment.is_published,
            },
            { preserveScroll: true },
        );
    }

    /** Persist a new question order after moving a question up or down. */
    function move(assessment: Assessment, index: number, direction: -1 | 1) {
        const ids = assessment.questions.map((question) => question.id);
        const target = index + direction;

        if (target < 0 || target >= ids.length) {
            return;
        }

        [ids[index], ids[target]] = [ids[target], ids[index]];

        router.post(
            `/admin/assessments/${assessment.id}/questions/reorder`,
            { ids },
            { preserveScroll: true },
        );
    }

    /** Remove a question from an assessment. */
    function removeQuestion(assessment: Assessment, question: Question) {
        if (!confirm('Remove this question?')) {
            return;
        }

        router.delete(
            `/admin/assessments/${assessment.id}/questions/${question.id}`,
            { preserveScroll: true },
        );
    }

    return (
        <>
            <Head title="Assessments" />

            <div className="flex flex-col gap-6 p-4">
                <AssessmentsHeader
                    onCreate={openCreate}
                    disabled={teachings.length === 0}
                />

                {assessments.length === 0 && <AssessmentsEmptyState />}

                <AssessmentsList
                    assessments={assessments}
                    questionTypes={questionTypes}
                    onEditAssessment={openEdit}
                    onDeleteAssessment={remove}
                    onTogglePublished={togglePublished}
                    onMoveQuestion={move}
                    onRemoveQuestion={removeQuestion}
                />
            </div>

            <AssessmentDialog
                open={open}
                onOpenChange={setOpen}
                editing={Boolean(editing)}
                teachings={teachings}
                form={form}
                onSubmit={submit}
            />
        </>
    );
}

/** Page header with the create-assessment action. */
function AssessmentsHeader({
    onCreate,
    disabled,
}: {
    onCreate: () => void;
    disabled: boolean;
}) {
    return (
        <div className="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 className="text-2xl font-semibold tracking-tight">
                    Assessments
                </h1>
                <p className="text-sm text-muted-foreground">
                    Attach questions to a teaching for parents to complete.
                </p>
            </div>
            <Button onClick={onCreate} disabled={disabled}>
                <Plus className="size-4" />
                New assessment
            </Button>
        </div>
    );
}

/** Placeholder shown when there are no assessments yet. */
function AssessmentsEmptyState() {
    return (
        <Card>
            <CardContent className="py-8 text-center text-sm text-muted-foreground">
                No assessments yet. Create one to start building questions.
            </CardContent>
        </Card>
    );
}

/** List of assessment cards wired to the page-level actions. */
function AssessmentsList({
    assessments,
    questionTypes,
    onEditAssessment,
    onDeleteAssessment,
    onTogglePublished,
    onMoveQuestion,
    onRemoveQuestion,
}: {
    assessments: Assessment[];
    questionTypes: QuestionTypeOption[];
    onEditAssessment: (assessment: Assessment) => void;
    onDeleteAssessment: (assessment: Assessment) => void;
    onTogglePublished: (assessment: Assessment) => void;
    onMoveQuestion: (
        assessment: Assessment,
        index: number,
        direction: -1 | 1,
    ) => void;
    onRemoveQuestion: (assessment: Assessment, question: Question) => void;
}) {
    return (
        <>
            {assessments.map((assessment) => (
                <AssessmentCard
                    key={assessment.id}
                    assessment={assessment}
                    questionTypes={questionTypes}
                    onEdit={() => onEditAssessment(assessment)}
                    onDelete={() => onDeleteAssessment(assessment)}
                    onTogglePublished={() => onTogglePublished(assessment)}
                    onMove={(index, direction) =>
                        onMoveQuestion(assessment, index, direction)
                    }
                    onRemoveQuestion={(question) =>
                        onRemoveQuestion(assessment, question)
                    }
                />
            ))}
        </>
    );
}

/** A single assessment card with its question builder. */
function AssessmentCard({
    assessment,
    questionTypes,
    onEdit,
    onDelete,
    onTogglePublished,
    onMove,
    onRemoveQuestion,
}: {
    assessment: Assessment;
    questionTypes: QuestionTypeOption[];
    onEdit: () => void;
    onDelete: () => void;
    onTogglePublished: () => void;
    onMove: (index: number, direction: -1 | 1) => void;
    onRemoveQuestion: (question: Question) => void;
}) {
    const [questionDialog, setQuestionDialog] = useState(false);
    const [editingQuestion, setEditingQuestion] = useState<Question | null>(
        null,
    );

    /** Open the question dialog primed with a blank question. */
    function addQuestion() {
        setEditingQuestion(null);
        setQuestionDialog(true);
    }

    /** Open the question dialog primed with an existing question. */
    function editQuestion(question: Question) {
        setEditingQuestion(question);
        setQuestionDialog(true);
    }

    return (
        <Card>
            <AssessmentCardHeader assessment={assessment} />

            <CardContent className="space-y-4">
                <AssessmentActions
                    assessment={assessment}
                    onTogglePublished={onTogglePublished}
                    onEdit={onEdit}
                    onAddQuestion={addQuestion}
                    onDelete={onDelete}
                />

                <AssessmentQuestionsList
                    assessment={assessment}
                    questionTypes={questionTypes}
                    onMove={onMove}
                    onEditQuestion={editQuestion}
                    onRemoveQuestion={onRemoveQuestion}
                />
            </CardContent>

            <QuestionDialog
                assessmentId={assessment.id}
                question={editingQuestion}
                questionTypes={questionTypes}
                open={questionDialog}
                onOpenChange={setQuestionDialog}
            />
        </Card>
    );
}

/** Title, summary metadata, and publish badge for an assessment. */
function AssessmentCardHeader({ assessment }: { assessment: Assessment }) {
    return (
        <CardHeader className="flex-row items-start justify-between gap-4">
            <div>
                <CardTitle>{assessment.title}</CardTitle>
                <CardDescription>
                    {assessment.teaching_title ?? 'Unlinked'} ·{' '}
                    {assessment.questions.length} questions ·{' '}
                    {assessment.total_points} points
                    {assessment.due_at
                        ? ` · due ${assessment.due_at.slice(0, 10)}`
                        : ''}
                </CardDescription>
            </div>
            <div className="flex items-center gap-2">
                <Badge
                    variant={
                        assessment.is_published ? 'default' : 'secondary'
                    }
                >
                    {assessment.is_published ? 'Published' : 'Draft'}
                </Badge>
            </div>
        </CardHeader>
    );
}

/** Action bar for an assessment: publish, edit, add question, delete. */
function AssessmentActions({
    assessment,
    onTogglePublished,
    onEdit,
    onAddQuestion,
    onDelete,
}: {
    assessment: Assessment;
    onTogglePublished: () => void;
    onEdit: () => void;
    onAddQuestion: () => void;
    onDelete: () => void;
}) {
    return (
        <div className="flex flex-wrap gap-2">
            <Button variant="outline" size="sm" onClick={onTogglePublished}>
                {assessment.is_published ? (
                    <EyeOff className="size-4" />
                ) : (
                    <Eye className="size-4" />
                )}
                {assessment.is_published ? 'Unpublish' : 'Publish'}
            </Button>
            <Button variant="outline" size="sm" onClick={onEdit}>
                <Pencil className="size-4" />
                Edit
            </Button>
            <Button variant="outline" size="sm" onClick={onAddQuestion}>
                <Plus className="size-4" />
                Add question
            </Button>
            <Button variant="ghost" size="sm" onClick={onDelete}>
                <Trash2 className="size-4 text-destructive" />
                Delete
            </Button>
        </div>
    );
}

/** Ordered list of an assessment's questions with reorder / edit controls. */
function AssessmentQuestionsList({
    assessment,
    questionTypes,
    onMove,
    onEditQuestion,
    onRemoveQuestion,
}: {
    assessment: Assessment;
    questionTypes: QuestionTypeOption[];
    onMove: (index: number, direction: -1 | 1) => void;
    onEditQuestion: (question: Question) => void;
    onRemoveQuestion: (question: Question) => void;
}) {
    const typeLabel = (type: QuestionType) =>
        questionTypes.find((option) => option.value === type)?.label ?? type;

    return (
        <ul className="divide-y rounded-md border">
            {assessment.questions.map((question, index) => (
                <QuestionRow
                    key={question.id}
                    question={question}
                    index={index}
                    total={assessment.questions.length}
                    typeLabel={typeLabel}
                    onMove={onMove}
                    onEdit={onEditQuestion}
                    onRemove={onRemoveQuestion}
                />
            ))}
            {assessment.questions.length === 0 && (
                <li className="p-3 text-muted-foreground">
                    No questions yet.
                </li>
            )}
        </ul>
    );
}

/** A single question row with its reorder, edit, and remove actions. */
function QuestionRow({
    question,
    index,
    total,
    typeLabel,
    onMove,
    onEdit,
    onRemove,
}: {
    question: Question;
    index: number;
    total: number;
    typeLabel: (type: QuestionType) => string;
    onMove: (index: number, direction: -1 | 1) => void;
    onEdit: (question: Question) => void;
    onRemove: (question: Question) => void;
}) {
    return (
        <li className="flex items-start gap-3 p-3 text-sm">
            <span className="w-6 shrink-0 text-muted-foreground">
                {index + 1}.
            </span>
            <div className="flex-1">
                <p className="font-medium">{question.prompt}</p>
                <p className="text-muted-foreground">
                    {typeLabel(question.type)} · {question.points} pts
                    {question.type === 'multiple_choice' && question.options
                        ? ` · ${question.options.choices.length} choices`
                        : ''}
                    {question.type === 'file_upload' && question.max_file_kb
                        ? ` · ≤${question.max_file_kb}KB (${question.accepted_types})`
                        : ''}
                </p>
            </div>
            <div className="flex shrink-0 gap-1">
                <Button
                    variant="ghost"
                    size="icon"
                    onClick={() => onMove(index, -1)}
                    disabled={index === 0}
                    aria-label="Move up"
                >
                    <ArrowUp className="size-4" />
                </Button>
                <Button
                    variant="ghost"
                    size="icon"
                    onClick={() => onMove(index, 1)}
                    disabled={index === total - 1}
                    aria-label="Move down"
                >
                    <ArrowDown className="size-4" />
                </Button>
                <Button
                    variant="ghost"
                    size="icon"
                    onClick={() => onEdit(question)}
                    aria-label="Edit question"
                >
                    <Pencil className="size-4" />
                </Button>
                <Button
                    variant="ghost"
                    size="icon"
                    onClick={() => onRemove(question)}
                    aria-label="Remove question"
                >
                    <Trash2 className="size-4 text-destructive" />
                </Button>
            </div>
        </li>
    );
}

/** Create / edit assessment dialog. */
function AssessmentDialog({
    open,
    onOpenChange,
    editing,
    teachings,
    form,
    onSubmit,
}: {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    editing: boolean;
    teachings: TeachingOption[];
    form: AssessmentForm;
    onSubmit: (event: React.FormEvent) => void;
}) {
    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>
                        {editing ? 'Edit assessment' : 'New assessment'}
                    </DialogTitle>
                    <DialogDescription>
                        A deadline cannot be earlier than the lesson publish
                        date.
                    </DialogDescription>
                </DialogHeader>

                <form onSubmit={onSubmit} className="space-y-4">
                    <AssessmentTeachingField form={form} teachings={teachings} />
                    <AssessmentTitleField form={form} />
                    <AssessmentInstructionsField form={form} />
                    <AssessmentDueField form={form} />
                    <AssessmentPublishedField form={form} />

                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            onClick={() => onOpenChange(false)}
                        >
                            Cancel
                        </Button>
                        <Button type="submit" disabled={form.processing}>
                            {editing ? 'Save changes' : 'Create assessment'}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}

/** Teaching selector for an assessment. */
function AssessmentTeachingField({
    form,
    teachings,
}: {
    form: AssessmentForm;
    teachings: TeachingOption[];
}) {
    return (
        <div className="grid gap-2">
            <Label htmlFor="assessment-teaching">Teaching *</Label>
            <Select
                value={form.data.teaching_id}
                onValueChange={(value) =>
                    form.setData('teaching_id', value)
                }
            >
                <SelectTrigger id="assessment-teaching">
                    <SelectValue />
                </SelectTrigger>
                <SelectContent>
                    {teachings.map((teaching) => (
                        <SelectItem
                            key={teaching.id}
                            value={String(teaching.id)}
                        >
                            {teaching.title}
                        </SelectItem>
                    ))}
                </SelectContent>
            </Select>
            {form.errors.teaching_id && (
                <p className="text-sm text-destructive">
                    {form.errors.teaching_id}
                </p>
            )}
        </div>
    );
}

/** Title input for an assessment. */
function AssessmentTitleField({ form }: { form: AssessmentForm }) {
    return (
        <div className="grid gap-2">
            <Label htmlFor="assessment-title">Title *</Label>
            <Input
                id="assessment-title"
                value={form.data.title}
                onChange={(e) => form.setData('title', e.target.value)}
                required
            />
            {form.errors.title && (
                <p className="text-sm text-destructive">
                    {form.errors.title}
                </p>
            )}
        </div>
    );
}

/** Instructions textarea for an assessment. */
function AssessmentInstructionsField({ form }: { form: AssessmentForm }) {
    return (
        <div className="grid gap-2">
            <Label htmlFor="assessment-instructions">Instructions</Label>
            <textarea
                id="assessment-instructions"
                rows={3}
                value={form.data.instructions}
                onChange={(e) =>
                    form.setData('instructions', e.target.value)
                }
                className="rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:ring-2 focus-visible:ring-ring"
            />
        </div>
    );
}

/** Deadline input for an assessment. */
function AssessmentDueField({ form }: { form: AssessmentForm }) {
    return (
        <div className="grid gap-2">
            <Label htmlFor="assessment-due">Deadline</Label>
            <Input
                id="assessment-due"
                type="date"
                value={form.data.due_at}
                onChange={(e) => form.setData('due_at', e.target.value)}
            />
            {form.errors.due_at && (
                <p className="text-sm text-destructive">
                    {form.errors.due_at}
                </p>
            )}
        </div>
    );
}

/** Publish toggle for an assessment. */
function AssessmentPublishedField({ form }: { form: AssessmentForm }) {
    return (
        <div className="flex items-center gap-2">
            <Checkbox
                id="assessment-published"
                checked={form.data.is_published}
                onCheckedChange={(value) =>
                    form.setData('is_published', value === true)
                }
            />
            <Label
                htmlFor="assessment-published"
                className="text-sm font-normal"
            >
                Publish to parents
            </Label>
        </div>
    );
}

/** Build / edit a single question, adapting fields to the chosen type. */
function QuestionDialog({
    assessmentId,
    question,
    questionTypes,
    open,
    onOpenChange,
}: {
    assessmentId: number;
    question: Question | null;
    questionTypes: QuestionTypeOption[];
    open: boolean;
    onOpenChange: (open: boolean) => void;
}) {
    const form = useForm({
        type: 'short_answer' as QuestionType,
        prompt: '',
        points: '1',
        choices: ['', ''] as string[],
        correct: 0,
        max_file_kb: '2048',
        accepted_types: 'pdf,docx',
    });

    // Re-seed the form each time the dialog opens for a given question.
    const [seed, setSeed] = useState<number | null>(null);

    if (open && seed !== (question?.id ?? -1)) {
        setSeed(question?.id ?? -1);
        form.setData({
            type: question?.type ?? 'short_answer',
            prompt: question?.prompt ?? '',
            points: String(question?.points ?? 1),
            choices: question?.options?.choices ?? ['', ''],
            correct: question?.options?.correct ?? 0,
            max_file_kb: String(question?.max_file_kb ?? 2048),
            accepted_types: question?.accepted_types ?? 'pdf,docx',
        });
        form.clearErrors();
    }

    /** Send only the fields relevant to the selected question type. */
    function submit(event: React.FormEvent) {
        event.preventDefault();

        form.transform((data) => ({
            type: data.type,
            prompt: data.prompt,
            points: Number(data.points),
            options:
                data.type === 'multiple_choice'
                    ? { choices: data.choices, correct: data.correct }
                    : null,
            max_file_kb:
                data.type === 'file_upload' ? Number(data.max_file_kb) : null,
            accepted_types:
                data.type === 'file_upload' ? data.accepted_types : null,
        }));

        const options = {
            preserveScroll: true,
            onSuccess: () => onOpenChange(false),
        };

        if (question) {
            form.patch(
                `/admin/assessments/${assessmentId}/questions/${question.id}`,
                options,
            );
        } else {
            form.post(`/admin/assessments/${assessmentId}/questions`, options);
        }
    }

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="max-h-[90vh] overflow-y-auto">
                <DialogHeader>
                    <DialogTitle>
                        {question ? 'Edit question' : 'Add question'}
                    </DialogTitle>
                </DialogHeader>

                <form onSubmit={submit} className="space-y-4">
                    <QuestionTypeField form={form} questionTypes={questionTypes} />
                    <QuestionPromptField form={form} />
                    <QuestionPointsField form={form} />

                    {/* Multiple choice options */}
                    {form.data.type === 'multiple_choice' && (
                        <MultipleChoiceOptions form={form} />
                    )}

                    {/* File upload constraints */}
                    {form.data.type === 'file_upload' && (
                        <FileUploadFields form={form} />
                    )}

                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            onClick={() => onOpenChange(false)}
                        >
                            Cancel
                        </Button>
                        <Button type="submit" disabled={form.processing}>
                            {question ? 'Save question' : 'Add question'}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}

/** Question type selector. */
function QuestionTypeField({
    form,
    questionTypes,
}: {
    form: QuestionForm;
    questionTypes: QuestionTypeOption[];
}) {
    return (
        <div className="grid gap-2">
            <Label htmlFor="question-type">Type *</Label>
            <Select
                value={form.data.type}
                onValueChange={(value) =>
                    form.setData('type', value as QuestionType)
                }
            >
                <SelectTrigger id="question-type">
                    <SelectValue />
                </SelectTrigger>
                <SelectContent>
                    {questionTypes.map((type) => (
                        <SelectItem key={type.value} value={type.value}>
                            {type.label}
                        </SelectItem>
                    ))}
                </SelectContent>
            </Select>
        </div>
    );
}

/** Question prompt textarea with its validation error. */
function QuestionPromptField({ form }: { form: QuestionForm }) {
    return (
        <div className="grid gap-2">
            <Label htmlFor="question-prompt">Prompt *</Label>
            <textarea
                id="question-prompt"
                rows={3}
                value={form.data.prompt}
                onChange={(e) => form.setData('prompt', e.target.value)}
                className="rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:ring-2 focus-visible:ring-ring"
                required
            />
            {form.errors.prompt && (
                <p className="text-sm text-destructive">
                    {form.errors.prompt}
                </p>
            )}
        </div>
    );
}

/** Question points input with its validation error. */
function QuestionPointsField({ form }: { form: QuestionForm }) {
    return (
        <div className="grid gap-2">
            <Label htmlFor="question-points">Points *</Label>
            <Input
                id="question-points"
                type="number"
                min={1}
                max={100}
                value={form.data.points}
                onChange={(e) => form.setData('points', e.target.value)}
                required
            />
            {form.errors.points && (
                <p className="text-sm text-destructive">
                    {form.errors.points}
                </p>
            )}
        </div>
    );
}

/** Editor for multiple choice options, including marking the correct one. */
function MultipleChoiceOptions({ form }: { form: QuestionForm }) {
    /** Update one multiple choice option. */
    function setChoice(index: number, value: string) {
        form.setData(
            'choices',
            form.data.choices.map((choice, i) =>
                i === index ? value : choice,
            ),
        );
    }

    // Backend errors for nested option fields are keyed "options.choices"/"options.correct".
    const errorFor = (key: string) =>
        (form.errors as Record<string, string | undefined>)[key];

    return (
        <div className="grid gap-2">
            <div className="flex items-center justify-between">
                <Label>Choices</Label>
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    onClick={() =>
                        form.setData('choices', [...form.data.choices, ''])
                    }
                >
                    <Plus className="size-4" />
                    Add choice
                </Button>
            </div>
            {form.data.choices.map((choice, index) => (
                <div key={index} className="flex items-center gap-2">
                    <input
                        type="radio"
                        name="correct"
                        checked={form.data.correct === index}
                        onChange={() => form.setData('correct', index)}
                        aria-label={`Mark choice ${index + 1} correct`}
                    />
                    <Input
                        value={choice}
                        onChange={(e) => setChoice(index, e.target.value)}
                        placeholder={`Choice ${index + 1}`}
                    />
                    {form.data.choices.length > 2 && (
                        <Button
                            type="button"
                            variant="ghost"
                            size="icon"
                            onClick={() =>
                                form.setData(
                                    'choices',
                                    form.data.choices.filter(
                                        (_, i) => i !== index,
                                    ),
                                )
                            }
                            aria-label="Remove choice"
                        >
                            <X className="size-4" />
                        </Button>
                    )}
                </div>
            ))}
            {errorFor('options.choices') && (
                <p className="text-sm text-destructive">
                    {errorFor('options.choices')}
                </p>
            )}
            {errorFor('options.correct') && (
                <p className="text-sm text-destructive">
                    {errorFor('options.correct')}
                </p>
            )}
        </div>
    );
}

/** File upload constraints: maximum size and accepted types. */
function FileUploadFields({ form }: { form: QuestionForm }) {
    return (
        <div className="grid gap-4 sm:grid-cols-2">
            <div className="grid gap-2">
                <Label htmlFor="max_file_kb">Max size (KB) *</Label>
                <Input
                    id="max_file_kb"
                    type="number"
                    min={1}
                    max={10240}
                    value={form.data.max_file_kb}
                    onChange={(e) =>
                        form.setData('max_file_kb', e.target.value)
                    }
                    required
                />
                {form.errors.max_file_kb && (
                    <p className="text-sm text-destructive">
                        {form.errors.max_file_kb}
                    </p>
                )}
            </div>
            <div className="grid gap-2">
                <Label htmlFor="accepted_types">Accepted types *</Label>
                <Input
                    id="accepted_types"
                    value={form.data.accepted_types}
                    onChange={(e) =>
                        form.setData('accepted_types', e.target.value)
                    }
                    placeholder="pdf,docx,jpg"
                    required
                />
                {form.errors.accepted_types && (
                    <p className="text-sm text-destructive">
                        {form.errors.accepted_types}
                    </p>
                )}
            </div>
        </div>
    );
}

AdminAssessments.layout = {
    breadcrumbs: [
        { title: 'Admin Overview', href: '/admin' },
        { title: 'Assessments', href: '/admin/assessments' },
    ],
};
