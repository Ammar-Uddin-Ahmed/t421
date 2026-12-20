<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One AI exchange: decision codes, retrieval ids, check results and latency. Never message text (docs/research/43 s3). */
class AiDecisionLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'ai_conversation_id', 'mode', 'decision', 'checks', 'retrieval_ids', 'model', 'input_tokens', 'output_tokens', 'latency_ms'];

    protected function casts(): array
    {
        return ['checks' => 'array', 'retrieval_ids' => 'array'];
    }
}
