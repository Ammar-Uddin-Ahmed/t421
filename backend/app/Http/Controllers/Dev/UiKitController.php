<?php

namespace App\Http\Controllers\Dev;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;

/**
 * Local-only showcase of every v2 UI component, in both themes and both directions (registered in routes/web.php).
 */
class UiKitController extends Controller
{
    public function __invoke(): View
    {
        return view('dev.ui-kit');
    }
}
