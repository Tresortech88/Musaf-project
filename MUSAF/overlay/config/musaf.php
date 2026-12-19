<?php
return [
    // Moteur de commission (configurable : aucune grille tarifaire figée)
    'markup'                 => (float) env('MUSAF_MARKUP', 0.20),          // majoration sur le prix de base
    'affiliate_share'        => (float) env('MUSAF_AFFILIATE_SHARE', 0.50), // part de la marge pour l'affilié
    'logistics_fee'          => (float) env('MUSAF_LOGISTICS_FEE', 3.00),   // USD par commande
    'deposit_rate'           => (float) env('MUSAF_DEPOSIT_RATE', 0.25),    // acompte client
    'commission_delay_hours' => (int) env('MUSAF_COMMISSION_DELAY_HOURS', 24),
    'unpaid_expiry_hours'    => (int) env('MUSAF_UNPAID_EXPIRY_HOURS', 2),
    'ref_session_key'        => 'musaf_aff_link',
    'ref_ttl_hours'          => (int) env('MUSAF_REF_TTL_HOURS', 168), // durée d'attribution : point encore à définir
];
