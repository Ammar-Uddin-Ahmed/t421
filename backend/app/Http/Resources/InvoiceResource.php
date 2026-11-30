<?php

namespace App\Http\Resources;

use App\Models\Invoice;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\URL;

/** @mixin Invoice */
class InvoiceResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'number' => $this->number,
            'type' => $this->type->value,
            'issued_at' => $this->issued_at->toIso8601String(),
            'subtotal' => (string) $this->subtotal,
            'vat_amount' => (string) $this->vat_amount,
            'total' => (string) $this->total,
            'currency' => $this->currency,
            'order_number' => $this->order?->number,
            'pdf_url' => route('api.v1.invoices.pdf', $this->number),
            'signed_pdf_url' => URL::temporarySignedRoute('invoices.signed', now()->addMinutes(30), ['invoice' => $this->number]),
        ];
    }
}
