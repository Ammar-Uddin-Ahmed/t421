<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One sitting of an exam (F-073). The server's clock sets the deadline; an answer sent after it is refused. */
class ExamSession extends Model
{
    protected $guarded = ['id'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['started_at' => 'datetime', 'expires_at' => 'datetime'];
    }

    public function quiz(): BelongsTo
    {
        return $this->belongsTo(Quiz::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function attempt(): BelongsTo
    {
        return $this->belongsTo(QuizAttempt::class, 'quiz_attempt_id');
    }

    public function isOpen(): bool
    {
        return $this->quiz_attempt_id === null;
    }

    public function secondsLeft(): ?int
    {
        return $this->expires_at === null ? null : max(0, (int) now()->diffInSeconds($this->expires_at, false));
    }
}
