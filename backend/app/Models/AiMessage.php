<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One turn in an AI conversation. Learner text is stored with personal data stripped; the text of a blocked input or a
 * withheld answer is never stored here (only, encrypted and for a limited time, on its AiFlag).
 */
class AiMessage extends Model
{
    /** Waiting for the queued job: a learner message not yet checked, or a reply not yet written. */
    public const STATUS_PENDING = 'pending';

    public const STATUS_SENT = 'sent';

    public const STATUS_BLOCKED = 'blocked';

    public const STATUS_ANSWERED = 'answered';

    public const STATUS_REFUSED = 'refused';

    /** A fixed reply to small talk or a question about the tutor (App\Services\Ai\SmallTalk): no model call. */
    public const STATUS_INFO = 'info';

    public const STATUS_WITHHELD = 'withheld';

    protected $fillable = ['ai_conversation_id', 'role', 'content', 'status', 'reason', 'citations', 'extra', 'personal_data_removed'];

    protected function casts(): array
    {
        return [
            'content' => 'encrypted',
            'citations' => 'array',
            'extra' => 'array',
            'personal_data_removed' => 'boolean',
        ];
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(AiConversation::class, 'ai_conversation_id');
    }
}
