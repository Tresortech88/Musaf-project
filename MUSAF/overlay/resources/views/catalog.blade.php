@extends('layouts.app')
@section('content')
<h1 style="margin-bottom:4px">Découvrez les produits MUSAF</h1>
<p class="mute" style="margin:0 0 14px">Payez 25 % maintenant, 75 % à la livraison. Vendeurs vérifiés, livraison suivie.</p>
<form class="row" style="margin-bottom:14px"><input name="q" value="{{ request('q') }}" placeholder="Rechercher un produit">
<select name="c" onchange="this.form.submit()" style="max-width:200px"><option value="">Toutes catégories</option>@foreach($categories as $c)<option value="{{ $c->slug }}" @selected(request('c')===$c->slug)>{{ $c->name }}</option>@endforeach</select></form>
<div class="grid">@forelse($products as $p)
<a class="card" href="{{ route('product',$p->slug) }}" style="{{ $p->stock<1?'opacity:.6':'' }}"><div class="art">{{ $p->emoji }}</div>
<b style="display:block;margin:10px 0 4px">{{ $p->name }}</b><div class="row"><b style="color:var(--navy)">{{ number_format($p->price,2,',',' ') }} $</b>
@if($p->stock<1)<span class="pill red">Rupture</span>@elseif($p->stock<=5)<span class="pill amber">Stock bas</span>@else<span class="pill green">En stock</span>@endif</div></a>
@empty<div class="card">Aucun produit trouvé.</div>@endforelse</div>
@endsection
