@extends('layouts.app')
@section('title','Suivi '.$order->number)
@section('content')
@use('App\Enums\OrderStatus')
<div class="row" style="margin-bottom:12px"><h1>Commande {{ $order->number }}</h1><span class="pill {{ $order->status->colorClass() }}">{{ $order->status->label() }}</span></div>
<div class="grid" style="grid-template-columns:repeat(auto-fit,minmax(300px,1fr))">
<div class="card"><b>{{ $order->product->emoji }} {{ $order->product->name }} ×{{ $order->quantity }}</b>
<div class="row" style="margin-top:10px"><span class="mute">Total</span><b>{{ number_format($order->total,2,',',' ') }} $</b></div>
<div class="row"><span class="mute">Acompte 25 %</span><b>{{ number_format($order->deposit_amount,2,',',' ') }} $</b></div>
<div class="row"><span class="mute">Solde 75 % à la livraison</span><b>{{ number_format($order->balance_amount,2,',',' ') }} $</b></div>
@if(in_array($order->status,[OrderStatus::PickedUp,OrderStatus::OutForDelivery]))<div class="ok" style="margin-top:14px">Code à donner au livreur : <b style="font-size:22px;letter-spacing:4px">{{ $order->delivery_code }}</b></div>@endif
@if($order->status===OrderStatus::Delivered)<form method="post" action="{{ route('order.balance',$order->track_token) }}" style="margin-top:14px">@csrf<button class="btn">Payer le solde · {{ number_format($order->balance_amount,2,',',' ') }} $</button></form>@endif
@if($order->status===OrderStatus::PendingPayment && ($last=$order->payments->where('kind','deposit')->last()) && $last->payment_url)<a class="btn" style="margin-top:14px" href="{{ $last->payment_url }}">Payer l’acompte</a>@endif
@if(in_array($order->status,[OrderStatus::PendingPayment,OrderStatus::Confirmed]))<form method="post" action="{{ route('order.cancel',$order->track_token) }}" style="margin-top:10px">@csrf<button class="btn o">Annuler la commande</button></form><p class="mute" style="font-size:12px">Le traitement de l’acompte en cas d’annulation est en cours de définition.</p>@endif
</div>
<div class="card"><b>Suivi</b><ul class="tl" style="margin-top:12px">@foreach($order->histories as $h)<li><b>{{ OrderStatus::from($h->to_status)->label() }}</b><br><span class="mute" style="font-size:12px">{{ $h->created_at->format('d/m H:i') }}</span></li>@endforeach</ul>
@if(in_array($order->status,[OrderStatus::Delivered,OrderStatus::OutForDelivery,OrderStatus::BalancePaid,OrderStatus::CommissionPending]))
<form method="post" action="{{ route('order.dispute',$order->track_token) }}">@csrf<label>Un problème avec cette commande ?</label><select name="reason">@foreach($reasons as $r)<option>{{ $r }}</option>@endforeach</select><textarea name="details" rows="2" placeholder="Décrivez le problème" style="margin-top:8px"></textarea><button class="btn o" style="margin-top:8px">Signaler un problème</button></form>@endif</div>
</div>
@if(in_array($order->status,[OrderStatus::PendingPayment])||$order->payments->contains('status','waiting'))<script>setTimeout(()=>location.reload(),8000)</script>@endif
@endsection
