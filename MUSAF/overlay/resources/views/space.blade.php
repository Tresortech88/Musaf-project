@extends('layouts.app')
@section('content')
<h1>Bonjour {{ $user->name }}</h1>
<p><span class="pill">{{ $user->role->label() }}</span> <span class="pill {{ $user->status==='active'?'green':'amber' }}">{{ $user->status==='active'?'Compte actif':'En attente de validation' }}</span></p>
@if($user->status!=='active')<div class="card">Votre demande est examinée par l’équipe MUSAF. Un compte créé n’est pas un acteur actif : vous serez prévenu dès la décision.</div>
@else<div class="card"><div class="mute">Solde disponible</div><div style="font:700 30px Poppins;color:var(--navy)">{{ number_format($balance,2,',',' ') }} $</div></div>
<p class="mute" style="font-size:13px;margin-top:14px">Les tableaux de bord complets de chaque espace arrivent à la phase suivante.</p>@endif
@endsection
