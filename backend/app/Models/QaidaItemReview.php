<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A scholar's mark on one item of a submitted Qaida recording set.
 *
 * @property int $qaida_recording_submission_id
 * @property string $item_key
 * @property int $scholar_id
 * @property string $verdict pass | minor | fail
 * @property ?list<string> $problems
 * @property ?string $note
 */
class QaidaItemReview extends Model
{
    public const VERDICTS = ['pass', 'minor', 'fail'];

    public const PROBLEMS = ['makhraj', 'sifaat', 'vowel', 'sukoon', 'shaddah', 'madd', 'unclear'];

    protected $fillable = ['qaida_recording_submission_id', 'item_key', 'scholar_id', 'verdict', 'problems', 'note'];

    protected function casts(): array
    {
        return ['problems' => 'array'];
    }

    /** @return array<string, string> problem => label */
    public static function problemLabels(): array
    {
        return [
            'makhraj' => __('Makhraj (wrong letter or place)'),
            'sifaat' => __('Sifaat (heavy or light)'),
            'vowel' => __('Wrong or unclear vowel'),
            'sukoon' => __('Sukoon or qalqalah'),
            'shaddah' => __('Shaddah not held'),
            'madd' => __('Madd too short or too long'),
            'unclear' => __('Unclear or noisy'),
        ];
    }

    public function submission(): BelongsTo
    {
        return $this->belongsTo(QaidaRecordingSubmission::class, 'qaida_recording_submission_id');
    }

    public function scholar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'scholar_id');
    }
}
