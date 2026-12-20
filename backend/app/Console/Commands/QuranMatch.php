<?php

namespace App\Console\Commands;

use App\Services\QuranMatcher;
use Illuminate\Console\Command;

/**
 * Reports which imported ayah(s) a string matches after normalisation (matching only; stored text is untouched).
 */
class QuranMatch extends Command
{
    protected $signature = 'quran:match
        {--text= : The string to look up}
        {--file= : A UTF-8 file with one string per line}';

    protected $description = 'Find which ayah(s) a string matches (diacritics, tatweel and alef/hamza variants ignored)';

    public function handle(QuranMatcher $matcher): int
    {
        $queries = [];
        if ($this->option('text') !== null && $this->option('text') !== '') {
            $queries[] = (string) $this->option('text');
        }
        if ($this->option('file')) {
            $path = (string) $this->option('file');
            if (! is_file($path)) {
                $this->error("File not found: {$path}");

                return self::FAILURE;
            }
            foreach (preg_split('/\R/u', (string) file_get_contents($path)) ?: [] as $line) {
                if (trim($line) !== '') {
                    $queries[] = $line;
                }
            }
        }
        if ($queries === []) {
            $this->error('Give --text="..." or --file=path.');

            return self::FAILURE;
        }

        foreach ($queries as $index => $query) {
            $result = $matcher->match($query);
            $this->line('Query '.($index + 1).': '.mb_strimwidth($query, 0, 80, '...'));
            if ($result['exact'] !== []) {
                foreach ($result['exact'] as $match) {
                    $this->info("  exact match (after normalisation): {$match['surah']}:{$match['ayah']}".($match['verbatim'] ? ' (identical character for character)' : ' (stored text differs in diacritics, tatweel or hamza/alef form)'));
                }

                continue;
            }
            if ($result['near'] === []) {
                $this->warn('  no match and no near miss.');

                continue;
            }
            $this->warn('  no exact match. Nearest ayat:');
            foreach ($result['near'] as $near) {
                $this->line("  {$near['surah']}:{$near['ayah']} differs by {$near['distance']} character(s) after normalisation");
                foreach ($near['diff'] as $segment) {
                    if ($segment['op'] === 'equal') {
                        continue;
                    }
                    $label = $segment['op'] === 'delete' ? 'only in your string' : 'only in the stored ayah';
                    $this->line("      {$label}: ".$segment['text'].'  ('.implode(' ', array_map(fn (string $char): string => sprintf('U+%04X', mb_ord($char)), mb_str_split($segment['text']))).')');
                }
            }
        }

        return self::SUCCESS;
    }
}
