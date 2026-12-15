@extends('admin.layout')
@section('title','Платежи')
@section('content')
<p>Платежи и возвраты записываются автоматически, без движения денег. Ручной учёт доступен в <a class="link" href="{{ route('admin.orders') }}">деталях заказа</a>.</p>
@forelse($payments as $payment)
    @include('admin.transaction',['order'=>$payment->order])
@empty<p>Зарегистрированных операций пока нет.</p>@endforelse
{{ $payments->links() }}
@endsection
