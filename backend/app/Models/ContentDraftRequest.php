<?php

namespace App\Models;

use App\Enums\ContentArea;
use Database\Factories\ContentDraftRequestFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One "Draft with AI" request (F-063). The queued job App\Jobs\DraftContentWithAi turns it into a draft ContentItem,
 * which then goes through scholar review like any other item.
 */
class ContentDraftRequest extends Model
{
    /** @use HasFactory<ContentDraftRequestFactory> */
    use HasFactory;

    public const KINDS = ['explanation', 'story', 'lesson', 'quiz'];

    public const STATUS_QUEUED = 'queued';

    public const STATUS_DONE = 'done';

    public const STATUS_FAILED = 'failed';

    protected $fillable = ['requested_by', 'kind', 'area', 'topic', 'audience', 'app', 'languages', 'based_on', 'status', 'content_item_id', 'error'];

    protected function casts(): array
    {
        return [
            'area' => ContentArea::class,
            'languages' => 'array',
            'based_on' => 'array',
        ];
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function contentItem(): BelongsTo
    {
        return $this->belongsTo(ContentItem::class);
    }
}
