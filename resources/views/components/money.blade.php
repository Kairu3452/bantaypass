@props(['amount'])
<span {{ $attributes }}>{{ config('bantaypass.currency_symbol') }}{{ number_format((float) $amount, 2) }}</span>
