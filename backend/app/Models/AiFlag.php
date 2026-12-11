<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * An AI moderation item for Admin > Safety > AI flags (F-093): a blocked input, a withheld answer or an answer a learner
 * reported. The text is encrypted, opening it is audit-logged, and it is erased after
 * lisan.ai.flagged_message_retention_days (docs/research/43 s4).
 */
class AiFlag extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_ACTIONED = 'actioned';

    public const STATUS_DISMISSED = 'dismissed';

    protected $fillable = ['user_id', 'ai_conversation_id', 'ai_message_id', 'stage', 'category', 'mode', 'text', 'note'];

    protected function casts(): array
    {
        return [
            'text' => 'encrypted',
            'text_purged_at' => 'datetime',
            'reviewed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function message(): BelongsTo
    {
        return $this->belongsTo(AiMessage::class, 'ai_message_id');
    }
}
