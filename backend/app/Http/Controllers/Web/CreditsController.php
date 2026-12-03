<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\QuranXmlParser;
use Illuminate\Contracts\View\View;

/** "About and credits": the Quran source attribution, with the Tanzil notice read from the committed data file. */
class CreditsController extends Controller
{
    public function __invoke(QuranXmlParser $parser): View
    {
        return view('credits', [
            'creditLine' => config('quran.credit_line'),
            'sourceUrl' => config('quran.source.url'),
            'notice' => $parser->readHeaderComment((string) config('quran.data_file')),
        ]);
    }
}
