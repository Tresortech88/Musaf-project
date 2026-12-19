<?php
namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Models\AffiliateLink;
use App\Models\Order;
use App\Models\Product;
use App\Services\CinetPayException;
use App\Services\InvalidTransition;
use App\Services\OrderPlacement;
use App\Services\OrderWorkflow;
use App\Services\OutOfStock;
use App\Services\PaymentService;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public const COMMUNES = ['Lubumbashi', 'Kampemba', 'Kenya', 'Katuba', 'Annexe', 'Ruashi', 'Rwashi'];
    public const DISPUTE_REASONS = ['Produit défectueux', 'Produit non conforme', 'Colis endommagé', 'Erreur d’expédition', 'Retard de livraison', 'Refus du colis'];

    public function store(Request $r, Product $product, OrderPlacement $placement)
    {
        $d = $r->validate([
            'name' => 'required|string|min:3|max:80',
            'phone' => ['required', 'regex:/^\+?[0-9 ]{9,15}$/'],
            'email' => 'nullable|email|max:120',
            'commune' => 'required|in:' . implode(',', self::COMMUNES),
            'address' => 'required|string|min:5|max:300',
            'quantity' => 'required|integer|min:1|max:10',
        ], [
            'phone.regex' => 'Numéro invalide. Exemple : 0974561230',
            'address.required' => 'Indiquez une adresse ou un repère.',
        ]);
        try {
            [$order, $payment] = $placement->place($product, $d, $this->sessionLink($product), $r->user());
        } catch (OutOfStock|CinetPayException $e) {
            return back()->withInput()->withErrors(['order' => $e->getMessage()]);
        }
        return redirect()->away($payment->payment_url);
    }

    public function track(string $token)
    {
        $order = Order::where('track_token', $token)->with(['product', 'histories', 'payments'])->firstOrFail();
        return view('tracking', ['order' => $order, 'reasons' => self::DISPUTE_REASONS]);
    }

    public function payBalance(string $token, PaymentService $payments)
    {
        $order = Order::where('track_token', $token)->firstOrFail();
        try {
            return redirect()->away($payments->startBalance($order)->payment_url);
        } catch (InvalidTransition|CinetPayException $e) {
            return back()->withErrors(['order' => $e->getMessage()]);
        }
    }

    /** Annulation possible avant la préparation. Le sort de l'acompte reste à définir (point ouvert du cadrage). */
    public function cancel(string $token, OrderWorkflow $wf)
    {
        $order = Order::where('track_token', $token)->firstOrFail();
        abort_unless(in_array($order->status, [OrderStatus::PendingPayment, OrderStatus::Confirmed], true), 422, 'Commande déjà en préparation.');
        $wf->transition($order, OrderStatus::Cancelled, null, 'Annulée par le client');
        return back()->with('ok', 'Commande annulée.');
    }

    public function dispute(string $token, Request $r, OrderWorkflow $wf)
    {
        $order = Order::where('track_token', $token)->firstOrFail();
        $d = $r->validate(['reason' => 'required|in:' . implode(',', self::DISPUTE_REASONS), 'details' => 'nullable|string|max:500']);
        try {
            $wf->openDispute($order, $d['reason'], $d['details'] ?? null);
        } catch (InvalidTransition $e) {
            return back()->withErrors(['order' => 'Un signalement n’est pas possible à ce stade.']);
        }
        return back()->with('ok', 'Signalement envoyé. La commission liée est bloquée pendant l’examen.');
    }

    private function sessionLink(Product $product): ?AffiliateLink
    {
        $ref = session(config('musaf.ref_session_key'));
        if (!$ref || now()->timestamp - $ref['at'] > config('musaf.ref_ttl_hours') * 3600) {
            return null;
        }
        $link = AffiliateLink::find($ref['link_id']);
        return $link && $link->product_id === $product->id ? $link : null;
    }
}
