<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A learner event recorded offline and sent later (F-096); the client id makes sending it twice harmless.
 *
 * @property int $user_id
 * @property string $client_id
 * @property string $type
 * @property array<string, mixed> $payload
 * @property Carbon $occurred_at
 * @property string $result
 * @property ?string $message
 */
class OfflineEvent extends Model
{
    protected $fillable = ['user_id', 'client_id', 'type', 'payload', 'occurred_at', 'result', 'message'];

    protected function casts(): array
    {
        return ['payload' => 'array', 'occurred_at' => 'datetime'];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
