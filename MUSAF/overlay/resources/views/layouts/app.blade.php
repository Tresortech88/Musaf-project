<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>@yield('title', 'MUSAF') — Connecter · Échanger · Grandir</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@600;700&display=swap" rel="stylesheet">
<style>
:root{--navy:#0A2463;--green:#16A34A;--bg:#F2F5FB;--ink:#0E1A33;--mute:#6B7794;--line:#E5E9F2;--red:#E5484D;--amber:#E8920B}
*{box-sizing:border-box}body{margin:0;font-family:Inter,sans-serif;background:var(--bg);color:var(--ink)}
h1,h2,h3{font-family:Poppins,sans-serif;margin:0}a{color:inherit;text-decoration:none}
.top{background:var(--navy);color:#fff;padding:14px 20px;display:flex;align-items:center;justify-content:space-between}
.top b{font-family:Poppins;font-size:18px;letter-spacing:.5px}.top nav{display:flex;gap:16px;font-size:13px;font-weight:600}
.wrap{max-width:980px;margin:0 auto;padding:20px}
.card{background:#fff;border-radius:18px;padding:18px;box-shadow:0 8px 24px -14px rgba(10,36,99,.25)}
.grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(210px,1fr));gap:14px}
.art{height:130px;border-radius:14px;display:flex;align-items:center;justify-content:center;font-size:56px;background:linear-gradient(135deg,var(--navy),var(--green))}
.btn{display:inline-block;border:0;border-radius:14px;padding:13px 18px;font:700 14px Inter;cursor:pointer;background:var(--green);color:#fff;width:100%;text-align:center}
.btn.n{background:var(--navy)}.btn.o{background:#fff;color:var(--red);box-shadow:inset 0 0 0 1.5px var(--red)}.btn[disabled]{opacity:.45}
.pill{display:inline-block;font-size:11px;font-weight:700;padding:3px 9px;border-radius:99px;background:#E7EDFB;color:var(--navy)}
.pill.green{background:#E3F5EA;color:#0F8A3C}.pill.red{background:#FDE9EA;color:var(--red)}.pill.amber{background:#FEF3DC;color:var(--amber)}
label{display:block;font-size:12px;font-weight:700;color:var(--mute);margin:12px 0 6px}
input,select,textarea{width:100%;border:1.5px solid var(--line);border-radius:12px;padding:12px;font:500 14px Inter;background:#fff}
input:focus,select:focus,textarea:focus{outline:none;border-color:var(--green)}
.err{background:#FDE9EA;color:#B3282D;border-radius:12px;padding:10px 14px;font-size:13px;margin-bottom:12px}
.ok{background:#E3F5EA;color:#0F8A3C;border-radius:12px;padding:10px 14px;font-size:13px;margin-bottom:12px}
.mute{color:var(--mute)}.row{display:flex;gap:12px;align-items:center;justify-content:space-between}
.split{display:flex;height:12px;border-radius:99px;overflow:hidden;gap:2px;margin:10px 0}
.tl{list-style:none;padding:0;margin:0}.tl li{padding:0 0 14px 26px;position:relative;font-size:14px}
.tl li::before{content:"";position:absolute;left:0;top:3px;width:14px;height:14px;border-radius:50%;background:var(--green)}
@media(max-width:600px){.wrap{padding:12px}}
</style>
</head>
<body>
<div class="top"><a href="{{ route('catalog') }}"><b>MUSAF</b></a>
<nav>@auth<a href="{{ route('space') }}">Mon espace</a><form method="post" action="{{ route('logout') }}" style="display:inline">@csrf<button style="background:none;border:0;color:#fff;font:inherit;cursor:pointer">Quitter</button></form>@else<a href="{{ route('login') }}">Connexion</a><a href="{{ route('register','affiliate') }}">Devenir affilié</a><a href="{{ route('register','merchant') }}">Vendre</a>@endauth</nav></div>
<div class="wrap">
@if(session('ok'))<div class="ok">{{ session('ok') }}</div>@endif
@if(session('err'))<div class="err">{{ session('err') }}</div>@endif
@if($errors->any())<div class="err">@foreach($errors->all() as $e){{ $e }}<br>@endforeach</div>@endif
@yield('content')
</div>
</body>
</html>
