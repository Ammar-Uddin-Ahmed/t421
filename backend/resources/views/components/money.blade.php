@props(['amount', 'currency' => 'SAR'])
<bdi {{ $attributes }}>{{ app()->getLocale() === 'ar' ? number_format((float) $amount, 2).' ر.س' : $currency.' '.number_format((float) $amount, 2) }}</bdi>
