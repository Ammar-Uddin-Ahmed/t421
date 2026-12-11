<?php

namespace App\Services;

use RuntimeException;

/** Thrown when an import is refused; nothing has been written. */
class QuranImportRefused extends RuntimeException
{
    /** @param  list<string>  $problems */
    public function __construct(public readonly array $problems)
    {
        parent::__construct('Import refused: '.implode(' ', array_slice($problems, 0, 3)));
    }
}
