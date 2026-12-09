<?php

namespace App\Models;

use App\Enums\ReportReason;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A report on a chat message, reviewed in Admin > Safety > Reported messages. */
class MessageReport extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_HIDDEN = 'hidden';

    public const STATUS_DISMISSED = 'dismissed';

    protected $fillable = ['message_id', 'reporter_id', 'reason', 'note'];

    protected function casts(): array
    {
        return ['reason' => ReportReason::class, 'reviewed_at' => 'datetime', 'message_purged_at' => 'datetime'];
    }

    /** The reported message, including one already hidden (soft-deleted). */
    public function message(): BelongsTo
    {
        return $this->belongsTo(Message::class)->withTrashed();
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reporter_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
