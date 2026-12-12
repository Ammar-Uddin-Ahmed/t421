<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A question the AI tutor could not answer from approved content (F-060 gap report), grouped by wording and site. No
 * learner is linked to it, and the text has had personal data removed before it is stored.
 */
class ContentGap extends Model
{
    public const STATUS_OPEN = 'open';

    public const STATUS_DRAFTED = 'drafted';

    public const STATUS_DISMISSED = 'dismissed';

    protected $fillable = ['app', 'question', 'fingerprint', 'times_asked', 'first_asked_at', 'last_asked_at'];

    protected function casts(): array
    {
        return ['first_asked_at' => 'datetime', 'last_asked_at' => 'datetime', 'handled_at' => 'datetime'];
    }

    public function draftRequest(): BelongsTo
    {
        return $this->belongsTo(ContentDraftRequest::class, 'content_draft_request_id');
    }

    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }
}
