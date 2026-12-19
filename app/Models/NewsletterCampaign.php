<?php

namespace App\Models;

use Database\Factories\NewsletterCampaignFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * A newsletter campaign composed and sent by staff.
 *
 * @property int $id
 * @property string $subject
 * @property string $body
 * @property string $status
 * @property int|null $recipients_count
 * @property Carbon|null $sent_at
 */
#[Fillable(['subject', 'body', 'status', 'recipients_count', 'sent_at'])]
class NewsletterCampaign extends Model
{
    /** @use HasFactory<NewsletterCampaignFactory> */
    use HasFactory;

    public const STATUS_DRAFT = 'draft';

    public const STATUS_SENT = 'sent';

    /**
     * Cast the dispatch timestamp.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sent_at' => 'datetime',
        ];
    }
}
