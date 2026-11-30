<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<style>
    body { font-family: sans-serif; font-size: 10pt; color: #14212B; }
    .ar { font-family: xbriyaz, dejavusans; direction: rtl; text-align: right; }
    h1 { font-size: 18pt; color: #0B2733; margin: 0; }
    .muted { color: #5B6770; }
    .brand { color: #0E5E6F; font-weight: bold; font-size: 16pt; }
    table { width: 100%; border-collapse: collapse; }
    .box td { vertical-align: top; padding: 4px 0; }
    .lines th { background: #0E5E6F; color: #fff; padding: 7px; font-size: 9pt; text-align: left; }
    .lines td { border-bottom: 1px solid #EDE6DA; padding: 7px; }
    .totals td { padding: 5px 7px; }
    .grand td { font-weight: bold; font-size: 12pt; border-top: 2px solid #0B2733; }
    .tag { display: inline; background: #DCEFF2; color: #0E5E6F; padding: 3px 8px; font-size: 9pt; }
    .num { text-align: right; }
</style>
</head>
<body>
    <table class="box">
        <tr>
            <td style="width:55%">
                <span class="brand">Lisan</span> <span class="ar brand">لسان</span><br>
                <span class="muted">{{ $invoice->seller_name }}</span><br>
                <span class="ar muted">{{ $invoice->seller_name_ar }}</span><br>
                <span class="muted">{{ $invoice->seller_address }}</span><br>
                <span class="muted">VAT No. / الرقم الضريبي: {{ $invoice->seller_vat_number }}</span><br>
                @if ($invoice->seller_cr_number)<span class="muted">CR No. / السجل التجاري: {{ $invoice->seller_cr_number }}</span>@endif
            </td>
            <td style="width:45%; text-align:right">
                <h1>{{ $invoice->isCreditNote() ? 'Credit Note' : 'Simplified Tax Invoice' }}</h1>
                <div class="ar" style="font-size:13pt">{{ $invoice->isCreditNote() ? 'إشعار دائن' : 'فاتورة ضريبية مبسطة' }}</div>
                <br>
                <span class="tag">{{ $invoice->number }}</span><br><br>
                <span class="muted">Issue date / تاريخ الإصدار:</span> {{ $invoice->issued_at->timezone('Asia/Riyadh')->format('Y-m-d H:i') }}<br>
                <span class="muted">Order / الطلب:</span> {{ $invoice->order?->number }}<br>
                @if ($invoice->relatedInvoice)<span class="muted">Original invoice / الفاتورة الأصلية:</span> {{ $invoice->relatedInvoice->number }}<br>@endif
            </td>
        </tr>
    </table>

    <br>
    <table class="box">
        <tr>
            <td style="width:60%">
                <strong>Bill to / العميل</strong><br>
                {{ $invoice->buyer_name }}<br>
                <span class="muted">{{ $invoice->buyer_email }}</span><br>
                @if ($invoice->buyer_vat_number)<span class="muted">VAT No.: {{ $invoice->buyer_vat_number }}</span>@endif
            </td>
            <td style="width:40%; text-align:right">
                <img src="{{ $qrDataUri }}" style="width:110px; height:110px">
            </td>
        </tr>
    </table>

    <br>
    <table class="lines">
        <thead>
            <tr>
                <th>Description / الوصف</th>
                <th class="num">Qty</th>
                <th class="num">Unit price</th>
                <th class="num">VAT %</th>
                <th class="num">VAT</th>
                <th class="num">Total (incl. VAT)</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($invoice->lines as $line)
                <tr>
                    <td>{{ $line->description_en }}<br><span class="ar muted">{{ $line->description_ar }}</span></td>
                    <td class="num">{{ rtrim(rtrim((string) $line->quantity, '0'), '.') }}</td>
                    <td class="num">{{ number_format((float) $line->unit_price, 2) }}</td>
                    <td class="num">{{ rtrim(rtrim((string) $line->vat_rate, '0'), '.') }}%</td>
                    <td class="num">{{ number_format((float) $line->vat_amount, 2) }}</td>
                    <td class="num">{{ number_format((float) $line->line_total, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <br>
    <table class="totals" style="width:50%; margin-left:50%">
        <tr><td>Total excl. VAT / الإجمالي غير شامل الضريبة</td><td class="num">{{ number_format((float) $invoice->subtotal, 2) }} {{ $invoice->currency }}</td></tr>
        <tr><td>VAT 15% / ضريبة القيمة المضافة</td><td class="num">{{ number_format((float) $invoice->vat_amount, 2) }} {{ $invoice->currency }}</td></tr>
        <tr class="grand"><td>Total / الإجمالي</td><td class="num">{{ number_format((float) $invoice->total, 2) }} {{ $invoice->currency }}</td></tr>
    </table>

    <br><br>
    <p class="muted" style="font-size:8pt">Invoice UUID: {{ $invoice->uuid }} · This invoice was generated electronically and complies with ZATCA e-invoicing (Phase 1) requirements.</p>
</body>
</html>
