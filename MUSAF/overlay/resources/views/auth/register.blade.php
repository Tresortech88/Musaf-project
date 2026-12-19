@extends('layouts.app')
@section('content')
<div class="card" style="max-width:480px;margin:20px auto"><h2>{{ $role==='merchant'?'Ouvrir ma boutique':'Devenir affilié' }}</h2>
<p class="mute" style="font-size:13px">Votre compte sera activé après validation par l’équipe MUSAF.</p>
<form method="post">@csrf
<label>Nom complet</label><input name="name" value="{{ old('name') }}" required>
<label>Téléphone</label><input name="phone" value="{{ old('phone') }}" required>
<label>Email (facultatif)</label><input name="email" type="email" value="{{ old('email') }}">
<label>Ville</label><input name="city" value="{{ old('city','Lubumbashi') }}" required>
@if($role==='merchant')<label>Nom de la boutique</label><input name="business_name" value="{{ old('business_name') }}" required><label>Adresse</label><input name="address" value="{{ old('address') }}" required>
@else<label>Pourquoi souhaitez-vous devenir affilié ?</label><textarea name="motivation" rows="3" required>{{ old('motivation') }}</textarea>
<label>Canaux utilisés</label>@foreach(['WhatsApp','Facebook','TikTok','Instagram'] as $c)<label style="display:inline-flex;gap:6px;margin-right:12px;font-weight:500;color:var(--ink)"><input type="checkbox" name="channels[]" value="{{ $c }}" style="width:auto"> {{ $c }}</label>@endforeach
<label>Audience principale</label><select name="audience"><option>Moins de 500</option><option>500 à 2 000</option><option>2 000 à 10 000</option><option>Plus de 10 000</option></select>@endif
<label>Mot de passe</label><input type="password" name="password" required><label>Confirmer le mot de passe</label><input type="password" name="password_confirmation" required>
<div style="margin-top:16px"><button class="btn">Envoyer ma demande</button></div></form></div>
@endsection
