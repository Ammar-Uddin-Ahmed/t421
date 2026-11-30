<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\InvoiceResource;
use App\Models\Invoice;
use App\Services\InvoiceService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class InvoiceController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        return InvoiceResource::collection($request->user()->invoices()->with('order')->latest('issued_at')->get());
    }

    public function pdf(Request $request, Invoice $invoice, InvoiceService $invoices): Response
    {
        abort_unless($invoice->user_id === $request->user()->id || $request->user()->isAdmin(), 404);

        return Storage::disk('local')->download($invoices->pdfPath($invoice), $invoice->number.'.pdf', [
            'Content-Type' => 'application/pdf',
        ]);
    }
}
