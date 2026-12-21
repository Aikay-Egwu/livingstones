<?php

namespace App\Http\Controllers\Admin;

use App\Actions\ImportNewsletterSubscribers;
use App\Actions\RecordAuditLog;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ImportNewsletterSubscribersRequest;
use App\Http\Requests\Admin\StoreNewsletterCampaignRequest;
use App\Http\Requests\Admin\StoreNewsletterSegmentRequest;
use App\Http\Requests\Admin\StoreNewsletterSubscriberRequest;
use App\Http\Requests\Admin\UpdateNewsletterCampaignRequest;
use App\Http\Requests\Admin\UpdateNewsletterSegmentRequest;
use App\Http\Requests\Admin\UpdateNewsletterSubscriberRequest;
use App\Jobs\SendNewsletterCampaign;
use App\Mail\NewsletterCampaignMail;
use App\Models\NewsletterCampaign;
use App\Models\NewsletterSegment;
use App\Models\NewsletterSend;
use App\Models\NewsletterSubscriber;
use App\Models\User;
use App\Services\NewsletterBody;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Staff console for the newsletter: subscriber and segment management, the
 * campaign builder, analytics, and compliance actions.
 */
class NewsletterController extends Controller
{
    /**
     * Dashboard: subscriber, segment, and campaign data with engagement analytics.
     */
    public function index(Request $request): Response
    {
        $filters = $this->filters($request);
        $segment = $filters['segment'] !== null ? NewsletterSegment::find($filters['segment']) : null;

        return Inertia::render('admin/newsletter', [
            'stats' => $this->stats(),
            'analytics' => $this->analytics(),
            'subscribers' => NewsletterSubscriber::query()
                ->when($filters['status'], fn (Builder $query, string $status) => $query->where('status', $status))
                ->when($filters['search'], fn (Builder $query, string $search) => $query->where(
                    fn (Builder $inner) => $inner->where('email', 'like', "%{$search}%")->orWhere('name', 'like', "%{$search}%"),
                ))
                ->when($segment !== null, fn (Builder $query) => $query->forSegment($segment))
                ->latest()
                ->paginate(15, ['*'], 'subscribers_page')
                ->withQueryString()
                ->through(fn (NewsletterSubscriber $subscriber) => $this->subscriberRow($subscriber)),
            'campaigns' => NewsletterCampaign::query()
                ->with('segment')
                ->withCount($this->engagementCounts())
                ->latest()
                ->get()
                ->map(fn (NewsletterCampaign $campaign) => $this->campaignRow($campaign)),
            'segments' => NewsletterSegment::query()
                ->orderBy('name')
                ->get()
                ->map(fn (NewsletterSegment $segment) => [
                    'id' => $segment->id,
                    'name' => $segment->name,
                    'description' => $segment->description(),
                    'tag' => $segment->tag,
                    'status' => $segment->status,
                    'role' => $segment->role,
                    'subscribers_count' => NewsletterSubscriber::query()->forSegment($segment)->count(),
                ]),
            'filters' => $filters,
        ]);
    }

    /**
     * Add a subscriber manually (audited by the model observer).
     */
    public function storeSubscriber(StoreNewsletterSubscriberRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $status = $data['status'] ?? NewsletterSubscriber::STATUS_CONFIRMED;

        NewsletterSubscriber::create([
            'email' => strtolower($data['email']),
            'name' => $data['name'] ?? null,
            'tags' => $data['tags'] ?? [],
            'source' => 'manual',
            'status' => $status,
            'confirmed_at' => $status === NewsletterSubscriber::STATUS_CONFIRMED ? now() : null,
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Subscriber added.')]);

        return back();
    }

    /**
     * Edit a subscriber's email, name, tags, or status.
     */
    public function updateSubscriber(UpdateNewsletterSubscriberRequest $request, NewsletterSubscriber $subscriber): RedirectResponse
    {
        $subscriber->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Subscriber updated.')]);

        return back();
    }

    /**
     * Remove a subscriber (and their delivery history) entirely.
     */
    public function destroySubscriber(NewsletterSubscriber $subscriber): RedirectResponse
    {
        $subscriber->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Subscriber removed.')]);

        return back();
    }

    /**
     * Import subscribers from an uploaded CSV, reporting any bad rows.
     */
    public function importSubscribers(ImportNewsletterSubscribersRequest $request, ImportNewsletterSubscribers $import, RecordAuditLog $audit): RedirectResponse
    {
        $file = $request->file('file');
        $result = $import->handle($file instanceof UploadedFile ? (string) $file->get() : '', 'import');

        $audit->handle('newsletter.subscribers.imported', null, $result);

        Inertia::flash('importResult', $result);
        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Imported :imported subscribers, skipped :skipped.', ['imported' => $result['imported'], 'skipped' => $result['skipped']]),
        ]);

        return back();
    }

    /**
     * Stream every subscriber as a CSV download and record the export.
     */
    public function exportSubscribers(RecordAuditLog $audit): StreamedResponse
    {
        $subscribers = NewsletterSubscriber::query()->orderBy('email')->get();

        $audit->handle('newsletter.subscribers.export');

        return response()->streamDownload(function () use ($subscribers): void {
            $out = fopen('php://output', 'w');

            if ($out === false) {
                return;
            }

            fputcsv($out, ['Email', 'Name', 'Status', 'Tags', 'Source', 'Confirmed At', 'Last Sent At']);

            foreach ($subscribers as $subscriber) {
                fputcsv($out, [
                    $subscriber->email,
                    $subscriber->name,
                    $subscriber->status,
                    implode(', ', $subscriber->tags ?? []),
                    $subscriber->source,
                    $subscriber->confirmed_at?->toDateString(),
                    $subscriber->last_sent_at?->toDateString(),
                ]);
            }

            fclose($out);
        }, 'newsletter-subscribers-'.now()->format('Ymd').'.csv', ['Content-Type' => 'text/csv']);
    }

    /**
     * GDPR: return everything stored about a subscriber as JSON.
     */
    public function exportSubscriberData(NewsletterSubscriber $subscriber, RecordAuditLog $audit): JsonResponse
    {
        $audit->handle('newsletter.subscriber.exported', $subscriber);

        return response()->json([
            'subscriber' => [
                'email' => $subscriber->email,
                'name' => $subscriber->name,
                'status' => $subscriber->status,
                'tags' => $subscriber->tags,
                'source' => $subscriber->source,
                'confirmed_at' => $subscriber->confirmed_at?->toIso8601String(),
                'unsubscribed_at' => $subscriber->unsubscribed_at?->toIso8601String(),
                'created_at' => $subscriber->created_at?->toIso8601String(),
            ],
            'deliveries' => $subscriber->sends()->get()->map(fn (NewsletterSend $send) => [
                'campaign_id' => $send->campaign_id,
                'status' => $send->status->value,
                'sent_at' => $send->sent_at?->toIso8601String(),
                'opened_at' => $send->opened_at?->toIso8601String(),
                'clicked_at' => $send->clicked_at?->toIso8601String(),
            ]),
        ]);
    }

    /**
     * GDPR: erase a subscriber and all of their delivery history.
     */
    public function eraseSubscriber(NewsletterSubscriber $subscriber, RecordAuditLog $audit): RedirectResponse
    {
        $audit->handle('newsletter.subscriber.erased', $subscriber, ['email' => $subscriber->email]);

        $subscriber->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Subscriber data erased.')]);

        return back();
    }

    /**
     * Create a segment used to target campaigns.
     */
    public function storeSegment(StoreNewsletterSegmentRequest $request): RedirectResponse
    {
        NewsletterSegment::create($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Segment created.')]);

        return back();
    }

    /**
     * Update a segment's criteria.
     */
    public function updateSegment(UpdateNewsletterSegmentRequest $request, NewsletterSegment $segment): RedirectResponse
    {
        $segment->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Segment updated.')]);

        return back();
    }

    /**
     * Delete a segment (campaigns keep their history via nullOnDelete).
     */
    public function destroySegment(NewsletterSegment $segment): RedirectResponse
    {
        $segment->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Segment deleted.')]);

        return back();
    }

    /**
     * Save a new campaign as a draft. The rich-text body is sanitized on save.
     */
    public function store(StoreNewsletterCampaignRequest $request, NewsletterBody $body): RedirectResponse
    {
        $data = $request->validated();

        NewsletterCampaign::create([
            'subject' => $data['subject'],
            'preview_text' => $data['preview_text'] ?? null,
            'body' => $body->sanitize($data['body']),
            'segment_id' => $data['segment_id'] ?? null,
            'status' => NewsletterCampaign::STATUS_DRAFT,
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Campaign saved as a draft.')]);

        return back();
    }

    /**
     * Update a draft campaign's content and targeting.
     */
    public function update(UpdateNewsletterCampaignRequest $request, NewsletterCampaign $campaign, NewsletterBody $body): RedirectResponse
    {
        $data = $request->validated();

        if (array_key_exists('body', $data)) {
            $data['body'] = $body->sanitize($data['body']);
        }

        $campaign->update($data);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Campaign updated.')]);

        return back();
    }

    /**
     * Delete a campaign that is not currently being delivered.
     */
    public function destroy(NewsletterCampaign $campaign): RedirectResponse
    {
        if ($campaign->status === NewsletterCampaign::STATUS_SENDING) {
            Inertia::flash('toast', ['type' => 'error', 'message' => __('This campaign is sending and cannot be deleted.')]);

            return back();
        }

        $campaign->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Campaign deleted.')]);

        return back();
    }

    /**
     * Render the sanitized campaign exactly as it will appear in the inbox.
     */
    public function preview(NewsletterCampaign $campaign, NewsletterBody $body): HttpResponse
    {
        return response()->view('mail.newsletter-campaign', [
            'subject' => $campaign->subject,
            'previewText' => $campaign->preview_text,
            'body' => $body->sanitize($campaign->body),
            'unsubscribeUrl' => null,
            'openUrl' => null,
        ]);
    }

    /**
     * Send a one-off test of the campaign to the requesting staff member.
     */
    public function testSend(Request $request, NewsletterCampaign $campaign): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        Mail::to($user->email)->send(new NewsletterCampaignMail($campaign));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Test email sent to :email.', ['email' => $user->email])]);

        return back();
    }

    /**
     * Schedule a campaign to be dispatched automatically at a future time.
     */
    public function schedule(Request $request, NewsletterCampaign $campaign): RedirectResponse
    {
        $validated = $request->validate([
            'scheduled_at' => ['required', 'date', 'after:now'],
        ]);

        $campaign->update([
            'scheduled_at' => $validated['scheduled_at'],
            'status' => NewsletterCampaign::STATUS_SCHEDULED,
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Campaign scheduled.')]);

        return back();
    }

    /**
     * Queue a campaign for batched delivery to its audience.
     */
    public function send(NewsletterCampaign $campaign): RedirectResponse
    {
        if (in_array($campaign->status, [NewsletterCampaign::STATUS_SENDING, NewsletterCampaign::STATUS_SENT], true)) {
            Inertia::flash('toast', ['type' => 'error', 'message' => __('This campaign has already been sent.')]);

            return back();
        }

        SendNewsletterCampaign::dispatch($campaign->id);

        Log::info('Newsletter campaign queued', ['campaign_id' => $campaign->id]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Campaign queued for delivery.')]);

        return back();
    }

    /**
     * Normalise the subscriber list filters from the request.
     *
     * @return array{status: string|null, search: string|null, segment: int|null}
     */
    private function filters(Request $request): array
    {
        $status = $request->string('status')->toString();
        $search = $request->string('search')->toString();

        return [
            'status' => in_array($status, NewsletterSubscriber::STATUSES, true) ? $status : null,
            'search' => $search !== '' ? $search : null,
            'segment' => $request->integer('segment') ?: null,
        ];
    }

    /**
     * Headline subscriber and campaign totals plus overall engagement rates.
     *
     * @return array<string, int|float>
     */
    private function stats(): array
    {
        $sends = NewsletterSend::query()->count();
        $opens = NewsletterSend::query()->whereNotNull('opened_at')->count();
        $clicks = NewsletterSend::query()->whereNotNull('clicked_at')->count();

        return [
            'total' => NewsletterSubscriber::query()->count(),
            'confirmed' => NewsletterSubscriber::query()->confirmed()->count(),
            'pending' => NewsletterSubscriber::query()->where('status', NewsletterSubscriber::STATUS_PENDING)->count(),
            'unsubscribed' => NewsletterSubscriber::query()->where('status', NewsletterSubscriber::STATUS_UNSUBSCRIBED)->count(),
            'drafts' => NewsletterCampaign::query()->where('status', NewsletterCampaign::STATUS_DRAFT)->count(),
            'scheduled' => NewsletterCampaign::query()->where('status', NewsletterCampaign::STATUS_SCHEDULED)->count(),
            'sent' => NewsletterCampaign::query()->where('status', NewsletterCampaign::STATUS_SENT)->count(),
            'openRate' => $sends > 0 ? round($opens / $sends * 100, 1) : 0.0,
            'clickRate' => $sends > 0 ? round($clicks / $sends * 100, 1) : 0.0,
        ];
    }

    /**
     * Per-campaign engagement for the most recent sends.
     *
     * @return array<int, array<string, int|string|null>>
     */
    private function analytics(): array
    {
        return NewsletterCampaign::query()
            ->sent()
            ->latest('sent_at')
            ->limit(12)
            ->withCount($this->engagementCounts())
            ->get()
            ->map(fn (NewsletterCampaign $campaign) => [
                'subject' => $campaign->subject,
                'recipients' => (int) $campaign->recipients_count,
                'opens' => (int) $campaign->getAttribute('opens_count'),
                'clicks' => (int) $campaign->getAttribute('clicks_count'),
            ])
            ->all();
    }

    /**
     * The record shape passed to the admin page for a subscriber.
     *
     * @return array<string, mixed>
     */
    private function subscriberRow(NewsletterSubscriber $subscriber): array
    {
        return [
            'id' => $subscriber->id,
            'email' => $subscriber->email,
            'name' => $subscriber->name,
            'status' => $subscriber->status,
            'tags' => $subscriber->tags ?? [],
            'source' => $subscriber->source,
            'confirmed_at' => $subscriber->confirmed_at?->toDateString(),
            'last_sent_at' => $subscriber->last_sent_at?->toDateString(),
        ];
    }

    /**
     * The record shape passed to the admin page for a campaign.
     *
     * @return array<string, mixed>
     */
    private function campaignRow(NewsletterCampaign $campaign): array
    {
        return [
            'id' => $campaign->id,
            'subject' => $campaign->subject,
            'slug' => $campaign->slug,
            'preview_text' => $campaign->preview_text,
            'body' => $campaign->body,
            'status' => $campaign->status,
            'segment_id' => $campaign->segment_id,
            'segment' => $campaign->segment?->name,
            'recipients_count' => $campaign->recipients_count,
            'sent_at' => $campaign->sent_at?->toDateTimeString(),
            'scheduled_at' => $campaign->scheduled_at?->toDateTimeString(),
            'opens' => (int) $campaign->getAttribute('opens_count'),
            'clicks' => (int) $campaign->getAttribute('clicks_count'),
        ];
    }

    /**
     * Sub-selects counting opens and clicks for the engagement columns.
     *
     * @return array<string, callable>
     */
    private function engagementCounts(): array
    {
        return [
            'sends as opens_count' => fn (Builder $query) => $query->whereNotNull('opened_at'),
            'sends as clicks_count' => fn (Builder $query) => $query->whereNotNull('clicked_at'),
        ];
    }
}
