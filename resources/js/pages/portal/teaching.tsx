import { Head, Link } from '@inertiajs/react';
import { ArrowLeft, Download, FileText } from 'lucide-react';

import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';

/** A downloadable resource with a signed, expiring URL. */
type TeachingResource = {
    title: string;
    url: string;
};

/** The full lesson delivered to signed-in members. */
type Teaching = {
    id: number;
    title: string;
    category: string;
    scripture: string | null;
    summary: string | null;
    body: string | null;
    video_url: string | null;
    video_embed_url: string | null;
    published_at: string | null;
    resources: TeachingResource[];
};

/** Member-only full lesson: notes, embedded video, and signed downloads. */
export default function PortalTeaching({ teaching }: { teaching: Teaching }) {
    return (
        <>
            <Head title={teaching.title} />

            <article className="mx-auto flex max-w-3xl flex-col gap-6 p-4">
                <div>
                    <Link
                        href="/portal/teachings"
                        className="inline-flex items-center gap-2 text-sm font-medium text-muted-foreground hover:text-foreground"
                    >
                        <ArrowLeft className="size-4" />
                        Back to teachings
                    </Link>
                    <p className="mt-4 font-mono text-xs tracking-widest text-muted-foreground uppercase">
                        {teaching.category}
                        {teaching.scripture ? ` · ${teaching.scripture}` : ''}
                    </p>
                    <h1 className="mt-2 text-3xl font-semibold tracking-tight">
                        {teaching.title}
                    </h1>
                </div>

                {/* Responsive embedded video player when a video is set. */}
                {teaching.video_embed_url ? (
                    <div className="aspect-video w-full overflow-hidden rounded-xl border bg-black">
                        <iframe
                            src={teaching.video_embed_url}
                            title={teaching.title}
                            className="h-full w-full"
                            allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                            allowFullScreen
                        />
                    </div>
                ) : (
                    teaching.video_url && (
                        <a
                            href={teaching.video_url}
                            target="_blank"
                            rel="noopener noreferrer"
                            className="text-sm font-medium text-primary underline"
                        >
                            Watch the video teaching
                        </a>
                    )
                )}

                {teaching.body && (
                    <div className="rounded-xl border bg-card p-6">
                        {/* Server-sanitized rich text (allowlist applied on save). */}
                        <div
                            className="space-y-4 leading-relaxed [&_a]:text-primary [&_a]:underline [&_blockquote]:border-l-4 [&_blockquote]:pl-4 [&_h2]:text-2xl [&_h3]:text-xl [&_li]:ml-5 [&_li]:list-disc [&_ol_>_li]:list-decimal"
                            dangerouslySetInnerHTML={{ __html: teaching.body }}
                        />
                    </div>
                )}

                {teaching.resources.length > 0 && (
                    <Card>
                        <CardHeader>
                            <CardTitle>Resources</CardTitle>
                        </CardHeader>
                        <CardContent className="space-y-2">
                            {teaching.resources.map((resource, index) => (
                                <a
                                    key={index}
                                    href={resource.url}
                                    className="flex items-center gap-3 rounded-md border p-3 text-sm hover:bg-accent"
                                >
                                    <FileText className="size-4 text-muted-foreground" />
                                    <span className="flex-1">
                                        {resource.title}
                                    </span>
                                    <Download className="size-4 text-muted-foreground" />
                                </a>
                            ))}
                        </CardContent>
                    </Card>
                )}
            </article>
        </>
    );
}

PortalTeaching.layout = {
    breadcrumbs: [{ title: 'Teachings', href: '/portal/teachings' }],
};
