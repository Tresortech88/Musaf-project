@extends('layouts.app')
@section('content')
<div class="card" style="max-width:420px;margin:20px auto"><h2>Connexion</h2>
<form method="post">@csrf<label>Téléphone</label><input name="phone" value="{{ old('phone') }}" required><label>Mot de passe</label><input type="password" name="password" required>
<div style="margin-top:16px"><button class="btn">Se connecter</button></div></form></div>
@endsection
