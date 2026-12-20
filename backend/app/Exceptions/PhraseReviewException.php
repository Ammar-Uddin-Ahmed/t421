<?php

namespace App\Exceptions;

use DomainException;

/** Raised when a phrase variant would be published without a qualified reviewer. */
class PhraseReviewException extends DomainException
{
    public static function reviewerRequired(): self
    {
        return new self('A phrase variant can only be published by an active admin or a content reviewer, with a review date.');
    }
}
