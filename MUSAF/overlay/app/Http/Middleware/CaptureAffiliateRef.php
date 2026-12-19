<?php
namespace App\Http\Middleware;

use App\Models\AffiliateLink;
use App\Models\LinkClick;
use Closure;
use Illuminate\Http\Request;

/** Règle 2 : le dernier lien utilisé avant la commande reçoit l'attribution. Le client ne voit rien. */
class CaptureAffiliateRef
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->isMethod('get') && ($code = $request->query('ref'))) {
            $link = AffiliateLink::where('code', strtoupper((string) $code))->first();
            if ($link) {
                session([config('musaf.ref_session_key') => ['link_id' => $link->id, 'at' => now()->timestamp]]);
                $link->increment('clicks');
                LinkClick::create([
                    'affiliate_link_id' => $link->id,
                    'ip_hash' => hash('sha256', (string) $request->ip() . config('app.key')),
                    'user_agent' => substr((string) $request->userAgent(), 0, 255),
                ]);
            }
        }
        return $next($request);
    }
}
