# MUSAF — Phase 1 : socle backend + paiement CinetPay

## Ce que contient cette livraison
- Base de données complète (utilisateurs par rôle, produits, liens affiliés et clics, commandes, historique, paiements, ledger, retraits, litiges)
- Machine à états des commandes (les 14 statuts du cadrage), avec droits par rôle
- Moteur de commission configurable (exemple du cadrage : 100 / 10 / 3 / 7)
- Règle 25 % / 75 % (le solde absorbe l'arrondi)
- Attribution : dernier lien utilisé, auto-achat refusé, lien invalide ignoré, produit en rupture non vendable
- CinetPay : initialisation du paiement, notification, vérification systématique auprès de l'API, contrôle montant et devise, idempotence
- Commandes planifiées : commission disponible après 24 h, expiration des acomptes non payés, rattrapage des notifications perdues
- Pages : catalogue, fiche produit + commande, suivi (code livreur, solde, annulation, signalement), connexion, inscription affilié et commerçant

## Installation (PHP 8.3+, Composer, extension sqlite ou mysql)
    ./setup.sh musaf
    cd musaf && php artisan serve

Comptes de démonstration (mot de passe : `password`) : admin 0990000000, affilié Aline 0891234567, livreur 0850000001, commerçants 0970000001 à 0970000003.

## Brancher CinetPay
1. Renseignez `CINETPAY_API_KEY` et `CINETPAY_SITE_ID` dans `.env`.
2. Exposez votre serveur en HTTPS public (ngrok : `ngrok http 8000`) et copiez l'URL dans `APP_URL` et `CINETPAY_PUBLIC_URL`.
3. Lancez le planificateur : `php artisan schedule:work`.

## Points à confirmer avec CinetPay
- Les paiements Airtel Money, Orange Money et M-Pesa en RDC sont-ils activés sur votre compte ?
- Les montants en USD peuvent-ils avoir des décimales ? (La doc indique "Integer". Par prudence, les prix sont en dollars entiers et l'acompte est arrondi au dollar supérieur.)
- Disponibilité de l'API de transfert pour payer les affiliés et les commerçants (phase 5).
- Le remboursement d'un acompte n'est pas géré par le code : il reste manuel.

## Prochaines phases
2. Tableaux de bord affilié et commerçant  3. Espace livreur  4. Administration (validations, litiges, moteur)  5. Retraits via transfert CinetPay  6. SMS/OTP et notifications  7. Production (VPS Nginx)
