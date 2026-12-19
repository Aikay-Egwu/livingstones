import { Head, router, useForm, usePage } from '@inertiajs/react';
import { Save } from 'lucide-react';

import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

/** A growth area staff can assess. */
type Area = { id: number; name: string; description: string | null };

/** A member available for selection. */
type Member = { id: number; name: string; email: string };

/** Recorded progress for one area. */
type Progress = {
    area_id: number;
    name: string;
    latest_score: number | null;
    history: {
        id: number;
        score: number;
        notes: string | null;
        recorded_on: string;
    }[];
};

/** Props supplied by the admin growth controller. */
type PageProps = {
    areas: Area[];
    members: Member[];
    selectedMember: Member | null;
    progress: Progress[];
    maxScore: number;
};

/** Values captured by the growth recording form. */
type RecordForm = {
    user_id: number | '';
    growth_area_id: string;
    score: string;
    notes: string;
    recorded_on: string;
};

/** Growth accountability tracker: record and visualise member progress. */
export default function AdminGrowth() {
    const { areas, members, selectedMember, progress, maxScore } =
        usePage<PageProps>().props;

    const form = useForm<RecordForm>({
        user_id: selectedMember?.id ?? '',
        growth_area_id: '',
        score: '',
        notes: '',
        recorded_on: new Date().toISOString().slice(0, 10),
    });

    /** Load the selected member's history into the page. */
    function selectMember(id: string) {
        router.get(
            '/admin/growth',
            id ? { member: id } : {},
            { preserveState: false },
        );
    }

    /** Save a new assessment for the selected member. */
    function submit(event: React.FormEvent) {
        event.preventDefault();
        form.post('/admin/growth', {
            preserveScroll: true,
            onSuccess: () => form.reset('growth_area_id', 'score', 'notes'),
        });
    }

    return (
        <>
            <Head title="Growth Tracker" />

            <div className="flex flex-col gap-6 p-4">
                <div>
                    <h1 className="text-2xl font-semibold tracking-tight">
                        Growth Tracker
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        Monitor and record each member&apos;s spiritual and
                        developmental growth.
                    </p>
                </div>

                {/* Member selector */}
                <div className="grid max-w-md gap-2">
                    <Label htmlFor="member">Member</Label>
                    <select
                        id="member"
                        value={selectedMember?.id ?? ''}
                        onChange={(e) => selectMember(e.target.value)}
                        className="h-9 rounded-md border border-input bg-transparent px-3 text-sm shadow-xs outline-none focus-visible:ring-2 focus-visible:ring-ring"
                    >
                        <option value="">Select a member</option>
                        {members.map((member) => (
                            <option key={member.id} value={member.id}>
                                {member.name}
                            </option>
                        ))}
                    </select>
                </div>

                {selectedMember && (
                    <>
                        {/* Current standing */}
                        <div className="grid gap-4 md:grid-cols-2">
                            {progress.map((area) => (
                                <Card key={area.area_id}>
                                    <CardHeader>
                                        <CardTitle>{area.name}</CardTitle>
                                        <CardDescription>
                                            {area.latest_score !== null
                                                ? `Latest score ${area.latest_score} / ${maxScore}`
                                                : 'No records yet'}
                                        </CardDescription>
                                    </CardHeader>
                                    <CardContent className="space-y-3">
                                        {area.latest_score !== null && (
                                            <div
                                                className="h-2 w-full overflow-hidden rounded-full bg-muted"
                                                role="progressbar"
                                                aria-valuenow={
                                                    area.latest_score
                                                }
                                                aria-valuemin={0}
                                                aria-valuemax={maxScore}
                                                aria-label={`${area.name} progress`}
                                            >
                                                <div
                                                    className="h-full rounded-full bg-primary"
                                                    style={{
                                                        width: `${Math.round((area.latest_score / maxScore) * 100)}%`,
                                                    }}
                                                />
                                            </div>
                                        )}
                                        {area.history.length > 0 && (
                                            <ul className="space-y-1 text-xs text-muted-foreground">
                                                {area.history.map((entry) => (
                                                    <li
                                                        key={entry.id}
                                                        className="flex justify-between gap-2"
                                                    >
                                                        <span>
                                                            {entry.recorded_on}
                                                        </span>
                                                        <span className="font-medium">
                                                            {entry.score}/
                                                            {maxScore}
                                                        </span>
                                                    </li>
                                                ))}
                                            </ul>
                                        )}
                                    </CardContent>
                                </Card>
                            ))}
                        </div>

                        {/* Record a new assessment */}
                        <Card>
                            <CardHeader>
                                <CardTitle>
                                    Record assessment for{' '}
                                    {selectedMember.name}
                                </CardTitle>
                            </CardHeader>
                            <CardContent>
                                <form
                                    onSubmit={submit}
                                    className="grid gap-4 sm:grid-cols-2"
                                >
                                    <div className="grid gap-2">
                                        <Label htmlFor="growth_area_id">
                                            Growth area *
                                        </Label>
                                        <select
                                            id="growth_area_id"
                                            value={form.data.growth_area_id}
                                            onChange={(e) =>
                                                form.setData(
                                                    'growth_area_id',
                                                    e.target.value,
                                                )
                                            }
                                            required
                                            className="h-9 rounded-md border border-input bg-transparent px-3 text-sm shadow-xs outline-none focus-visible:ring-2 focus-visible:ring-ring"
                                        >
                                            <option value="" disabled>
                                                Select an area
                                            </option>
                                            {areas.map((area) => (
                                                <option
                                                    key={area.id}
                                                    value={area.id}
                                                >
                                                    {area.name}
                                                </option>
                                            ))}
                                        </select>
                                        {form.errors.growth_area_id && (
                                            <p className="text-sm text-destructive">
                                                {form.errors.growth_area_id}
                                            </p>
                                        )}
                                    </div>

                                    <div className="grid gap-2">
                                        <Label htmlFor="score">
                                            Score (1–{maxScore}) *
                                        </Label>
                                        <Input
                                            id="score"
                                            type="number"
                                            min={1}
                                            max={maxScore}
                                            value={form.data.score}
                                            onChange={(e) =>
                                                form.setData(
                                                    'score',
                                                    e.target.value,
                                                )
                                            }
                                            required
                                        />
                                        {form.errors.score && (
                                            <p className="text-sm text-destructive">
                                                {form.errors.score}
                                            </p>
                                        )}
                                    </div>

                                    <div className="grid gap-2">
                                        <Label htmlFor="recorded_on">
                                            Date *
                                        </Label>
                                        <Input
                                            id="recorded_on"
                                            type="date"
                                            value={form.data.recorded_on}
                                            onChange={(e) =>
                                                form.setData(
                                                    'recorded_on',
                                                    e.target.value,
                                                )
                                            }
                                            required
                                        />
                                        {form.errors.recorded_on && (
                                            <p className="text-sm text-destructive">
                                                {form.errors.recorded_on}
                                            </p>
                                        )}
                                    </div>

                                    <div className="grid gap-2 sm:col-span-2">
                                        <Label htmlFor="notes">Notes</Label>
                                        <textarea
                                            id="notes"
                                            rows={3}
                                            value={form.data.notes}
                                            onChange={(e) =>
                                                form.setData(
                                                    'notes',
                                                    e.target.value,
                                                )
                                            }
                                            className="rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:ring-2 focus-visible:ring-ring"
                                        />
                                    </div>

                                    <div className="sm:col-span-2">
                                        <Button
                                            type="submit"
                                            disabled={form.processing}
                                        >
                                            <Save className="size-4" />
                                            Save assessment
                                        </Button>
                                    </div>
                                </form>
                            </CardContent>
                        </Card>
                    </>
                )}
            </div>
        </>
    );
}

AdminGrowth.layout = {
    breadcrumbs: [
        { title: 'Admin Overview', href: '/admin' },
        { title: 'Growth Tracker', href: '/admin/growth' },
    ],
};
