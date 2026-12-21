import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft, Upload } from 'lucide-react';

import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

/** The child completing the assessment. */
type Child = { id: number; name: string };

/** A question, stripped of its correct answer for the parent. */
type Question = {
    id: number;
    type: 'multiple_choice' | 'short_answer' | 'file_upload';
    prompt: string;
    points: number;
    choices: string[];
    accepted_types: string | null;
    max_file_kb: number | null;
};

/** The assessment being completed. */
type Assessment = {
    id: number;
    title: string;
    instructions: string | null;
    due_at: string | null;
    questions: Question[];
};

/** Values captured for a single answer. */
type AnswerValue = {
    answer_text: string;
    selected_option: number | null;
    file: File | null;
};

/** Form payload: answers keyed by question id. */
type FormData = { answers: Record<string, AnswerValue> };

/** Looks up a nested validation error by its key. */
type ErrorLookup = (key: string) => string | undefined;

/** Merges a partial change into one question's answer. */
type AnswerChange = (id: number, patch: Partial<AnswerValue>) => void;

/** Blank answer map for every question. */
function initialAnswers(questions: Question[]): Record<string, AnswerValue> {
    return Object.fromEntries(
        questions.map((question) => [
            String(question.id),
            { answer_text: '', selected_option: null, file: null },
        ]),
    );
}

/**
 * Renders one input per question — choice, free text, or file upload — and
 * submits every answer for the child.
 */
export default function PortalAssessment({
    child,
    assessment,
}: {
    child: Child;
    assessment: Assessment;
}) {
    const form = useForm<FormData>({
        answers: initialAnswers(assessment.questions),
    });

    // Nested error keys ("answers.1.selected_option") aren't in the typed shape.
    const errorFor = (key: string) =>
        (form.errors as Record<string, string | undefined>)[key];

    /** Merge a partial change into one question's answer. */
    function setAnswer(id: number, patch: Partial<AnswerValue>) {
        const key = String(id);
        form.setData('answers', {
            ...form.data.answers,
            [key]: { ...form.data.answers[key], ...patch },
        });
    }

    /** Submit all answers as multipart form data (files included). */
    function submit(event: React.FormEvent) {
        event.preventDefault();
        form.post(`/portal/assessments/${assessment.id}/children/${child.id}`, {
            forceFormData: true,
            preserveScroll: true,
        });
    }

    return (
        <>
            <Head title={`Assessment · ${assessment.title}`} />

            <div className="mx-auto flex max-w-3xl flex-col gap-6 p-4">
                <BackLink />

                <AssessmentHeader child={child} assessment={assessment} />

                <form onSubmit={submit} className="flex flex-col gap-4">
                    {assessment.questions.map((question, index) => (
                        <QuestionCard
                            key={question.id}
                            question={question}
                            index={index}
                            answer={form.data.answers[String(question.id)]}
                            onChange={setAnswer}
                            errorFor={errorFor}
                        />
                    ))}

                    <SubmitBar
                        error={errorFor('answers')}
                        processing={form.processing}
                    />
                </form>
            </div>
        </>
    );
}

/** Back navigation to the parent's assessment list. */
function BackLink() {
    return (
        <div>
            <Button asChild variant="ghost" size="sm">
                <Link href="/portal/assessments">
                    <ArrowLeft className="size-4" />
                    Back to assessments
                </Link>
            </Button>
        </div>
    );
}

/** Assessment title, child/due summary, and optional instructions. */
function AssessmentHeader({
    child,
    assessment,
}: {
    child: Child;
    assessment: Assessment;
}) {
    return (
        <Card>
            <CardHeader>
                <CardTitle>{assessment.title}</CardTitle>
                <CardDescription>
                    For {child.name}
                    {assessment.due_at ? ` · Due ${assessment.due_at}` : ''}
                </CardDescription>
            </CardHeader>
            {assessment.instructions && (
                <CardContent className="text-sm text-muted-foreground">
                    {assessment.instructions}
                </CardContent>
            )}
        </Card>
    );
}

/** One question: numbered prompt, points, its answer input, and errors. */
function QuestionCard({
    question,
    index,
    answer,
    onChange,
    errorFor,
}: {
    question: Question;
    index: number;
    answer: AnswerValue;
    onChange: AnswerChange;
    errorFor: ErrorLookup;
}) {
    return (
        <Card>
            <CardHeader>
                <CardTitle className="text-base">
                    {index + 1}. {question.prompt}
                </CardTitle>
                <CardDescription>
                    {question.points} point
                    {question.points === 1 ? '' : 's'}
                </CardDescription>
            </CardHeader>
            <CardContent className="space-y-2">
                {question.type === 'multiple_choice' && (
                    <ChoiceInput
                        question={question}
                        answer={answer}
                        onChange={onChange}
                    />
                )}
                {question.type === 'short_answer' && (
                    <ShortAnswerInput
                        question={question}
                        answer={answer}
                        onChange={onChange}
                    />
                )}
                {question.type === 'file_upload' && (
                    <FileUploadInput question={question} onChange={onChange} />
                )}
                <AnswerErrors question={question} errorFor={errorFor} />
            </CardContent>
        </Card>
    );
}

/** Radio choices for a multiple-choice question. */
function ChoiceInput({
    question,
    answer,
    onChange,
}: {
    question: Question;
    answer: AnswerValue;
    onChange: AnswerChange;
}) {
    return (
        <div className="space-y-2">
            {question.choices.map((choice, choiceIndex) => (
                <label
                    key={choiceIndex}
                    className="flex items-center gap-2 text-sm"
                >
                    <input
                        type="radio"
                        name={`question-${question.id}`}
                        value={choiceIndex}
                        checked={answer.selected_option === choiceIndex}
                        onChange={() =>
                            onChange(question.id, {
                                selected_option: choiceIndex,
                            })
                        }
                    />
                    {choice}
                </label>
            ))}
        </div>
    );
}

/** Free-text answer box. */
function ShortAnswerInput({
    question,
    answer,
    onChange,
}: {
    question: Question;
    answer: AnswerValue;
    onChange: AnswerChange;
}) {
    return (
        <textarea
            rows={3}
            value={answer.answer_text}
            onChange={(e) =>
                onChange(question.id, { answer_text: e.target.value })
            }
            className="w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:ring-2 focus-visible:ring-ring"
        />
    );
}

/** File picker for a file-upload question. */
function FileUploadInput({
    question,
    onChange,
}: {
    question: Question;
    onChange: AnswerChange;
}) {
    return (
        <div className="grid gap-2">
            <Label
                htmlFor={`file-${question.id}`}
                className="flex items-center gap-2 text-sm text-muted-foreground"
            >
                <Upload className="size-4" />
                {question.accepted_types
                    ? `Accepted: ${question.accepted_types}`
                    : 'Upload a file'}
                {question.max_file_kb
                    ? ` · Max ${Math.round(question.max_file_kb / 1024)} MB`
                    : ''}
            </Label>
            <Input
                id={`file-${question.id}`}
                type="file"
                accept={question.accepted_types
                    ?.split(',')
                    .map((type) => `.${type.trim()}`)
                    .join(',')}
                onChange={(e) =>
                    onChange(question.id, { file: e.target.files?.[0] ?? null })
                }
            />
        </div>
    );
}

/** Inline validation messages for one question. */
function AnswerErrors({
    question,
    errorFor,
}: {
    question: Question;
    errorFor: ErrorLookup;
}) {
    return (
        <>
            {errorFor(`answers.${question.id}.selected_option`) && (
                <p className="text-sm text-destructive">
                    {errorFor(`answers.${question.id}.selected_option`)}
                </p>
            )}
            {errorFor(`answers.${question.id}.answer_text`) && (
                <p className="text-sm text-destructive">
                    {errorFor(`answers.${question.id}.answer_text`)}
                </p>
            )}
            {errorFor(`answers.${question.id}.file`) && (
                <p className="text-sm text-destructive">
                    {errorFor(`answers.${question.id}.file`)}
                </p>
            )}
        </>
    );
}

/** Form-level validation error and the submit button. */
function SubmitBar({
    error,
    processing,
}: {
    error?: string;
    processing: boolean;
}) {
    return (
        <>
            {error && <p className="text-sm text-destructive">{error}</p>}
            <Button type="submit" disabled={processing}>
                Submit assessment
            </Button>
        </>
    );
}

PortalAssessment.layout = {
    breadcrumbs: [{ title: 'Assessments', href: '/portal/assessments' }],
};
