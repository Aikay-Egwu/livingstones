import { Head } from '@inertiajs/react';
import { Sparkles } from 'lucide-react';

import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';

/** A growth area and its recorded history for the signed-in member. */
type GrowthArea = {
    id: number;
    name: string;
    description: string | null;
    latest_score: number | null;
    history: { score: number; recorded_on: string }[];
};

/**
 * Read-only growth overview so members can see how they are progressing
 * across each area our team tracks.
 */
export default function PortalGrowth({
    areas,
    maxScore,
}: {
    areas: GrowthArea[];
    maxScore: number;
}) {
    return (
        <>
            <Head title="My Growth" />

            <div className="flex flex-col gap-6 p-4">
                <div>
                    <h1 className="text-2xl font-semibold tracking-tight">
                        My Growth
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        Progress recorded by our team across each area of
                        discipleship.
                    </p>
                </div>

                <div className="grid gap-4 md:grid-cols-2">
                    {areas.map((area) => {
                        const hasScore = area.latest_score !== null;
                        const percent = hasScore
                            ? Math.round((area.latest_score! / maxScore) * 100)
                            : 0;

                        return (
                            <Card key={area.id}>
                                <CardHeader>
                                    <CardTitle>{area.name}</CardTitle>
                                    {area.description && (
                                        <CardDescription>
                                            {area.description}
                                        </CardDescription>
                                    )}
                                </CardHeader>
                                <CardContent className="space-y-3">
                                    {hasScore ? (
                                        <>
                                            {/* Score bar relative to the tracked maximum */}
                                            <div className="flex items-center justify-between text-sm">
                                                <span className="text-muted-foreground">
                                                    Latest score
                                                </span>
                                                <span className="font-medium">
                                                    {area.latest_score} /{' '}
                                                    {maxScore}
                                                </span>
                                            </div>
                                            <div
                                                className="h-2 w-full overflow-hidden rounded-full bg-muted"
                                                role="progressbar"
                                                aria-valuenow={
                                                    area.latest_score ?? 0
                                                }
                                                aria-valuemin={0}
                                                aria-valuemax={maxScore}
                                                aria-label={`${area.name} progress`}
                                            >
                                                <div
                                                    className="h-full rounded-full bg-primary"
                                                    style={{
                                                        width: `${percent}%`,
                                                    }}
                                                />
                                            </div>
                                            <p className="text-xs text-muted-foreground">
                                                {area.history.length}{' '}
                                                {area.history.length === 1
                                                    ? 'entry'
                                                    : 'entries'}{' '}
                                                recorded
                                            </p>
                                        </>
                                    ) : (
                                        <p className="flex items-center gap-2 text-sm text-muted-foreground">
                                            <Sparkles
                                                className="size-4"
                                                aria-hidden="true"
                                            />
                                            No records yet.
                                        </p>
                                    )}
                                </CardContent>
                            </Card>
                        );
                    })}
                </div>
            </div>
        </>
    );
}

PortalGrowth.layout = {
    breadcrumbs: [{ title: 'My Growth', href: '/portal/growth' }],
};
