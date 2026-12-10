<?php

namespace App\Http\Resources;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Order */
class OrderResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'number' => $this->number,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            // F-098: the course fee before any scholarship, and the discount taken off before VAT.
            'list_price' => $this->list_price !== null ? (string) $this->list_price : null,
            'discount_amount' => (string) $this->discount_amount,
            'scholarship_percent' => $this->scholarship_id ? $this->scholarship?->percent : null,
            'subtotal' => (string) $this->subtotal,
            'vat_rate' => (string) $this->vat_rate,
            'vat_amount' => (string) $this->vat_amount,
            'total' => (string) $this->total,
            'refunded_amount' => (string) $this->refunded_amount,
            'currency' => $this->currency,
            'paid_at' => $this->paid_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'course' => new CourseResource($this->whenLoaded('course')),
            'cohort' => new CohortResource($this->whenLoaded('cohort')),
            'invoice_number' => $this->whenLoaded('invoice', fn () => $this->invoice?->number),
        ];
    }
}
