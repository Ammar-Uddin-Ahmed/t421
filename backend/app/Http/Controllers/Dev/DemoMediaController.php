<?php

namespace App\Http\Controllers\Dev;

use App\Console\Commands\SeedLessonDemo;
use App\Http\Controllers\Controller;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Serves the DEMO lesson videos made by `lisan:seed-lesson-demo` (never in production). Going through Laravel gives
 * HTTP Range support (206 Partial Content), which `php artisan serve` does not offer for public files, so learners
 * can seek forwards and backwards. Real lesson videos come from YouTube, Vimeo or a CDN, which support Range.
 */
class DemoMediaController extends Controller
{
    public function __invoke(string $file): BinaryFileResponse
    {
        abort_if(app()->environment('production'), 404);

        $path = SeedLessonDemo::videoPath($file);
        abort_unless(is_file($path), 404);

        return response()->file($path, ['Content-Type' => 'video/mp4']);
    }
}
