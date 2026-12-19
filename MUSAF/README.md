# MUSAF — Connecter • Échanger • Grandir
Plateforme de social-commerce et d'affiliation (Laravel 12 + PostgreSQL + CinetPay).

Ce dépôt contient le code MUSAF (dossier `overlay/`) à poser sur un Laravel 12 neuf.

## Installation (Windows, cmd)
1. PHP 8.3, Composer, Git, PostgreSQL installés ; créer la base `musaf`.
2. `git clone <url-du-depot> MUSAF && cd MUSAF`
3. `install.bat` (crée `..\musaf-app`)
4. Configurer la base dans `.env`, puis `php artisan migrate:fresh --seed` et `php artisan serve`.

Comptes de démo (mot de passe `password`) : admin 990000000, affilié 891234567, livreur 850000001.
Détails : voir `LISEZMOI.md`.
