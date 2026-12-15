<a class="row" href="{{ route('admin.order',$order) }}">
    <b>{{ $order->reference }} · {{ $payment->status==='refunded'?'Возврат':($payment->status==='paid'?'Оплата':$payment->status) }}</b>
    <span>{{ ['manual'=>'Ручной учёт','demo'=>'Операция'][$payment->provider]??$payment->provider }} · {{ $payment->external_id }}</span>
    <span>{{ $payment->created_at?->format('d.m.Y H:i') }}</span>
    <b>{{ number_format($payment->amount_cents/100,2,',',' ') }} {{ $order->currency }}</b>
</a>
