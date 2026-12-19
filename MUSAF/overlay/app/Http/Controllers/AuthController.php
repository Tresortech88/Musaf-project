<?php
namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\AffiliateProfile;
use App\Models\MerchantProfile;
use App\Models\User;
use App\Support\Phone;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class AuthController extends Controller
{
    public function showLogin() { return view('auth.login'); }

    public function login(Request $r)
    {
        $d = $r->validate(['phone' => 'required|string', 'password' => 'required|string']);
        $user = User::where('phone', Phone::normalize($d['phone']))->first();
        if (!$user || !Auth::attempt(['phone' => $user->phone, 'password' => $d['password']], $r->boolean('remember'))) {
            return back()->withInput($r->only('phone'))->withErrors(['phone' => 'Numéro ou mot de passe incorrect.']);
        }
        $r->session()->regenerate();
        return redirect()->intended(route('space'));
    }

    public function showRegister(string $role)
    {
        abort_unless(in_array($role, ['affiliate', 'merchant'], true), 404);
        return view('auth.register', ['role' => $role]);
    }

    /** Un compte créé n'est pas un acteur actif : validation obligatoire par MUSAF (A05, A14.2). */
    public function register(Request $r, string $role)
    {
        abort_unless(in_array($role, ['affiliate', 'merchant'], true), 404);
        $d = $r->validate([
            'name' => 'required|string|min:3|max:80',
            'phone' => ['required', 'regex:/^\+?[0-9 ]{9,15}$/'],
            'email' => 'nullable|email|max:120',
            'city' => 'required|string|max:60',
            'password' => 'required|string|min:6|confirmed',
            'business_name' => $role === 'merchant' ? 'required|string|max:120' : 'nullable',
            'address' => $role === 'merchant' ? 'required|string|max:200' : 'nullable',
            'motivation' => $role === 'affiliate' ? 'required|string|max:500' : 'nullable',
            'channels' => 'nullable|array',
            'audience' => 'nullable|string|max:40',
        ]);
        $phone = Phone::normalize($d['phone']);
        if (User::where('phone', $phone)->exists()) {
            return back()->withInput()->withErrors(['phone' => 'Ce numéro a déjà un compte. Connectez-vous.']);
        }
        $user = DB::transaction(function () use ($d, $role, $phone) {
            $u = User::create([
                'name' => $d['name'], 'phone' => $phone, 'email' => $d['email'] ?? null, 'city' => $d['city'],
                'password' => $d['password'], 'role' => $role === 'merchant' ? Role::Merchant : Role::Affiliate, 'status' => 'pending',
            ]);
            if ($role === 'merchant') {
                MerchantProfile::create(['user_id' => $u->id, 'business_name' => $d['business_name'], 'address' => $d['address']]);
            } else {
                AffiliateProfile::create([
                    'user_id' => $u->id, 'code' => 'AFF' . str_pad((string) random_int(0, 9999), 4, '0', STR_PAD_LEFT) . $u->id,
                    'motivation' => $d['motivation'], 'channels' => $d['channels'] ?? [], 'audience' => $d['audience'] ?? null,
                ]);
            }
            return $u;
        });
        Auth::login($user);
        return redirect()->route('space');
    }

    public function logout(Request $r)
    {
        Auth::logout();
        $r->session()->invalidate();
        $r->session()->regenerateToken();
        return redirect()->route('catalog');
    }

    public function space(Request $r)
    {
        $u = $r->user()->load(['affiliateProfile', 'merchantProfile']);
        return view('space', ['user' => $u, 'balance' => $u->availableBalance($u->role === Role::Merchant ? 'supplier' : 'affiliate')]);
    }
}
