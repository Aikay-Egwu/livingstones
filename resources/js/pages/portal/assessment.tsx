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
                <div>
                    <Button asChild variant="ghost" size="sm">
                        <Link href="/portal/assessments">
                            <ArrowLeft className="size-4" />
                            Back to assessments
                        </Link>
                    </Button>
                </div>

                <Card>
                    <CardHeader>
                        <CardTitle>{assessment.title}</CardTitle>
                        <CardDescription>
                            For {child.name}
                            {assessment.due_at
                                ? ` · Due ${assessment.due_at}`
                                : ''}
                        </CardDescription>
                    </CardHeader>
                    {assessment.instructions && (
                        <CardContent className="text-sm text-muted-foreground">
                            {assessment.instructions}
                        </CardContent>
                    )}
                </Card>

                <form onSubmit={submit} className="flex flex-col gap-4">
                    {assessment.questions.map((question, index) => {
                        const answer = form.data.answers[String(question.id)];

                        return (
                            <Card key={question.id}>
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
                                        <div className="space-y-2">
                                            {question.choices.map(
                                                (choice, choiceIndex) => (
                                                    <label
                                                        key={choiceIndex}
                                                        className="flex items-center gap-2 text-sm"
                                                    >
                                                        <input
                                                            type="radio"
                                                            name={`question-${question.id}`}
                                                            value={choiceIndex}
                                                            checked={
                                                                answer.selected_option ===
                                                                choiceIndex
                                                            }
                                                            onChange={() =>
                                                                setAnswer(
                                                                    question.id,
                                                                    {
                                                                        selected_option:
                                                                            choiceIndex,
                                                                    },
                                                                )
                                                            }
                                                        />
                                                        {choice}
                                                    </label>
                                                ),
                                            )}
                                        </div>
                                    )}

                                    {question.type === 'short_answer' && (
                                        <textarea
                                            rows={3}
                                            value={answer.answer_text}
                                            onChange={(e) =>
                                                setAnswer(question.id, {
                                                    answer_text: e.target.value,
                                                })
                                            }
                                            className="w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:ring-2 focus-visible:ring-ring"
                                        />
                                    )}

                                    {question.type === 'file_upload' && (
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
                                                    .map(
                                                        (type) =>
                                                            `.${type.trim()}`,
                                                    )
                                                    .join(',')}
                                                onChange={(e) =>
                                                    setAnswer(question.id, {
                                                        file:
                                                            e.target
                                                                .files?.[0] ??
                                                            null,
                                                    })
                                                }
                                            />
                                        </div>
                                    )}

                                    {errorFor(
                                        `answers.${question.id}.selected_option`,
                                    ) && (
                                        <p className="text-sm text-destructive">
                                            {errorFor(
                                                `answers.${question.id}.selected_option`,
                                            )}
                                        </p>
                                    )}
                                    {errorFor(
                                        `answers.${question.id}.answer_text`,
                                    ) && (
                                        <p className="text-sm text-destructive">
                                            {errorFor(
                                                `answers.${question.id}.answer_text`,
                                            )}
                                        </p>
                                    )}
                                    {errorFor(
                                        `answers.${question.id}.file`,
                                    ) && (
                                        <p className="text-sm text-destructive">
                                            {errorFor(
                                                `answers.${question.id}.file`,
                                            )}
                                        </p>
                                    )}
                                </CardContent>
                            </Card>
                        );
                    })}

                    {errorFor('answers') && (
                        <p className="text-sm text-destructive">
                            {errorFor('answers')}
                        </p>
                    )}

                    <Button type="submit" disabled={form.processing}>
                        Submit assessment
                    </Button>
                </form>
            </div>
        </>
    );
}

PortalAssessment.layout = {
    breadcrumbs: [{ title: 'Assessments', href: '/portal/assessments' }],
};
