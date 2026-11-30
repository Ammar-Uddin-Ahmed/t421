<?php

namespace App\Services;

use App\Enums\InvoiceType;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\Refund;
use chillerlan\QRCode\QRCode;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Mpdf\Mpdf;

/**
 * Simplified tax invoices (B2C) and credit notes following ZATCA e-invoicing Phase 1:
 * sequential numbering, seller VAT number, 15% VAT breakdown and a TLV/Base64 QR code.
 * Phase 2 (Fatoora API clearance/reporting with cryptographic stamp) is out of MVP scope.
 */
class InvoiceService
{
    public function issueForOrder(Order $order): Invoice
    {
        if ($existing = $order->invoice()->first()) {
            return $existing;
        }

        $order->loadMissing(['user.studentProfile', 'course', 'cohort']);

        return DB::transaction(function () use ($order): Invoice {
            $issuedAt = now();
            $invoice = Invoice::create([
                'number' => $this->nextNumber(InvoiceType::Invoice, $issuedAt),
                'type' => InvoiceType::Invoice,
                'order_id' => $order->id,
                'user_id' => $order->user_id,
                'uuid' => (string) Str::uuid(),
                'issued_at' => $issuedAt,
                ...$this->sellerSnapshot(),
                'buyer_name' => $order->user->name,
                'buyer_email' => $order->user->email,
                'buyer_vat_number' => $order->user->studentProfile?->vat_number,
                'subtotal' => $order->subtotal,
                'vat_amount' => $order->vat_amount,
                'total' => $order->total,
                'currency' => $order->currency,
                'zatca_qr' => $this->zatcaQr((string) $order->total, (string) $order->vat_amount, $issuedAt),
            ]);

            $invoice->lines()->create([
                'description_en' => $order->course->title_en.' — '.$order->cohort->name,
                'description_ar' => $order->course->title_ar.' — '.$order->cohort->name,
                'quantity' => 1,
                'unit_price' => $order->subtotal,
                'vat_rate' => $order->vat_rate,
                'vat_amount' => $order->vat_amount,
                'line_total' => $order->total,
            ]);

            return $invoice;
        });
    }

    public function issueCreditNote(Refund $refund): Invoice
    {
        $order = $refund->order()->with(['user', 'course', 'invoice'])->firstOrFail();
        $rate = (string) $order->vat_rate;

        // Refund amount is VAT-inclusive; split it back into net + VAT.
        $gross = (string) $refund->amount;
        $net = bcdiv($gross, bcadd('1', bcdiv($rate, '100', 6), 6), 2);
        $vat = bcsub($gross, $net, 2);

        return DB::transaction(function () use ($order, $refund, $gross, $net, $vat, $rate): Invoice {
            $issuedAt = now();
            $note = Invoice::create([
                'number' => $this->nextNumber(InvoiceType::CreditNote, $issuedAt),
                'type' => InvoiceType::CreditNote,
                'order_id' => $order->id,
                'user_id' => $order->user_id,
                'related_invoice_id' => $order->invoice?->id,
                'uuid' => (string) Str::uuid(),
                'issued_at' => $issuedAt,
                ...$this->sellerSnapshot(),
                'buyer_name' => $order->user->name,
                'buyer_email' => $order->user->email,
                'subtotal' => $net,
                'vat_amount' => $vat,
                'total' => $gross,
                'currency' => $order->currency,
                'zatca_qr' => $this->zatcaQr($gross, $vat, $issuedAt),
            ]);

            $note->lines()->create([
                'description_en' => 'Refund — '.$order->course->title_en.($refund->reason ? ' ('.$refund->reason.')' : ''),
                'description_ar' => 'استرداد — '.$order->course->title_ar,
                'quantity' => 1,
                'unit_price' => $net,
                'vat_rate' => $rate,
                'vat_amount' => $vat,
                'line_total' => $gross,
            ]);

            $refund->update(['credit_note_id' => $note->id]);

            return $note;
        });
    }

    /** Render (and cache) the bilingual PDF; returns the storage path on the local disk. */
    public function pdfPath(Invoice $invoice): string
    {
        $path = 'invoices/'.$invoice->number.'.pdf';

        if ($invoice->pdf_path && Storage::disk('local')->exists($invoice->pdf_path)) {
            return $invoice->pdf_path;
        }

        $invoice->loadMissing(['lines', 'relatedInvoice']);

        $mpdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4',
            'margin_top' => 14,
            'margin_bottom' => 14,
            'autoScriptToLang' => true,
            'autoLangToFont' => true,
            'tempDir' => storage_path('app/mpdf'),
        ]);
        $mpdf->SetTitle($invoice->number);
        $mpdf->WriteHTML(view('invoices.pdf', [
            'invoice' => $invoice,
            'qrDataUri' => $this->qrImage($invoice->zatca_qr),
        ])->render());

        Storage::disk('local')->put($path, $mpdf->Output('', 'S'));
        $invoice->update(['pdf_path' => $path]);

        return $path;
    }

    /**
     * ZATCA Phase 1 QR: TLV (tag, length, value) of seller name, VAT no., timestamp, total, VAT — Base64 encoded.
     */
    public function zatcaQr(string $total, string $vat, Carbon $issuedAt): string
    {
        $fields = [
            1 => (string) config('lisan.seller.name'),
            2 => (string) config('lisan.seller.vat_number'),
            3 => $issuedAt->copy()->utc()->format('Y-m-d\TH:i:s\Z'),
            4 => number_format((float) $total, 2, '.', ''),
            5 => number_format((float) $vat, 2, '.', ''),
        ];

        $tlv = '';
        foreach ($fields as $tag => $value) {
            $tlv .= chr($tag).chr(strlen($value)).$value;
        }

        return base64_encode($tlv);
    }

    /**
     * Decode a ZATCA TLV QR payload back into its fields (used by tests and the admin view).
     *
     * @return array<int, string>
     */
    public function decodeZatcaQr(string $base64): array
    {
        $bytes = base64_decode($base64);
        $fields = [];
        $i = 0;

        while ($i < strlen($bytes)) {
            $tag = ord($bytes[$i]);
            $len = ord($bytes[$i + 1]);
            $fields[$tag] = substr($bytes, $i + 2, $len);
            $i += 2 + $len;
        }

        return $fields;
    }

    public function qrImage(string $payload): string
    {
        return (new QRCode)->render($payload);
    }

    /** @return array<string, string|null> */
    private function sellerSnapshot(): array
    {
        return [
            'seller_name' => config('lisan.seller.name'),
            'seller_name_ar' => config('lisan.seller.name_ar'),
            'seller_vat_number' => config('lisan.seller.vat_number'),
            'seller_cr_number' => config('lisan.seller.cr_number'),
            'seller_address' => config('lisan.seller.address'),
        ];
    }

    /** Gap-free sequential numbering per type and year, serialised with a Postgres advisory lock. */
    private function nextNumber(InvoiceType $type, Carbon $issuedAt): string
    {
        $prefix = ($type === InvoiceType::Invoice ? 'INV' : 'CN').'-'.$issuedAt->year.'-';

        if (DB::getDriverName() === 'pgsql') {
            DB::select('select pg_advisory_xact_lock(?)', [crc32($prefix)]);
        }

        $last = Invoice::where('number', 'like', $prefix.'%')->orderByDesc('number')->value('number');
        $seq = $last ? ((int) Str::afterLast($last, '-')) + 1 : 1;

        return $prefix.str_pad((string) $seq, 6, '0', STR_PAD_LEFT);
    }
}
