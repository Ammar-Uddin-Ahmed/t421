<?php

namespace App\Console\Commands;

use App\Services\QaidaRecordingService;
use Illuminate\Console\Command;
use Illuminate\Validation\ValidationException;

/**
 * Send a folder of computer-voice Qaida sounds (one file per item, named after its key) to the scholar board. Scholars
 * mark every item in Qaida reviews; failed items need a tutor's recording instead.
 */
class QaidaImportVoice extends Command
{
    protected $signature = 'qaida:import-voice {folder : Folder of files named after their Qaida item, for example letters.02.mp3}
        {--voice=SILMA TTS : Name of the computer voice}
        {--attribution=Qaida sounds made with SILMA TTS (Apache 2.0) in a voice from the ClArTTS corpus (CC BY 4.0, MBZUAI), checked by the Lisan scholar board : Credit shown with the audio}
        {--licence=SILMA TTS Apache 2.0; ClArTTS reference voice CC BY 4.0 : Licence of the audio}';

    protected $description = 'Send computer-voice Qaida sounds to the scholar board for review';

    public function handle(QaidaRecordingService $service): int
    {
        try {
            $submission = $service->submitGenerated((string) $this->argument('folder'), (string) $this->option('voice'), [
                'attribution' => (string) $this->option('attribution'),
                'licence' => (string) $this->option('licence'),
            ]);
        } catch (ValidationException $e) {
            $this->error((string) collect($e->errors())->flatten()->first());

            return self::FAILURE;
        }
        $this->info("Sent {$submission->item_count} Qaida sounds to the scholar board (set {$submission->id}). Scholars mark them in Qaida reviews.");

        return self::SUCCESS;
    }
}
