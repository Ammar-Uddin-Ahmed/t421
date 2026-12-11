<?php

namespace App\Services\Speech;

use RuntimeException;

/** The speech service is not configured, refused the audio or could not be reached. The message is safe to show. */
class SpeechToTextException extends RuntimeException {}
