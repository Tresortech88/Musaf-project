@extends('layouts.app')
@section('title', $product->name)
@section('content')
<div class="grid" style="grid-template-columns:repeat(auto-fit,minmax(300px,1fr))">
<div><div class="art" style="height:260px;font-size:96px">{{ $product->emoji }}</div>
<h1 style="margin:14px 0 6px">{{ $product->name }}</h1><div style="font:700 26px Poppins;color:var(--navy)">{{ number_format($product->price,2,',',' ') }} $</div>
<p class="mute">{{ $product->description }}</p>
@php($dep=\App\Services\PaymentPlan::split($product->price,(float)config('musaf.deposit_rate'),(bool)config('cinetpay.integer_amounts')))
<div class="card"><b>Comment vous payez</b><div class="split"><i style="width:25%;background:var(--green)"></i><i style="width:75%;background:var(--navy)"></i></div>
<div class="row"><span><b style="color:#0F8A3C">25 %</b> maintenant : {{ number_format($dep[0],2,',',' ') }} $</span><span><b>75 %</b> à la livraison : {{ number_format($dep[1],2,',',' ') }} $</span></div></div>
<p class="mute" style="font-size:13px">Vendeur vérifié : {{ $product->merchant->merchantProfile->business_name ?? '' }} · Livraison à Lubumbashi en 24 à 48 h.</p></div>
<div class="card">
@if($product->isPurchasable())
<h3>Commander</h3>
<form method="post" action="{{ route('order.store',$product->slug) }}">@csrf
<label>Nom complet</label><input name="name" value="{{ old('name') }}" required>
<label>Téléphone Mobile Money</label><input name="phone" value="{{ old('phone') }}" placeholder="0974 561 230" required>
<label>Email (facultatif)</label><input name="email" type="email" value="{{ old('email') }}">
<label>Commune</label><select name="commune">@foreach(\App\Http\Controllers\OrderController::COMMUNES as $c)<option @selected(old('commune')===$c)>{{ $c }}</option>@endforeach</select>
<label>Adresse et repère</label><textarea name="address" rows="2" required>{{ old('address') }}</textarea>
<label>Quantité</label><input name="quantity" type="number" min="1" max="{{ min(10,$product->stock) }}" value="{{ old('quantity',1) }}">
<div style="margin-top:16px"><button class="btn">Payer l’acompte avec Mobile Money</button></div>
</form>
@else<div class="err">Ce produit est en rupture de stock.</div>@endif
</div></div>
@endsection
