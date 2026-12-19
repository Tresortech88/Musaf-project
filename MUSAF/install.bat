@echo off
REM MUSAF - installation Windows (cmd). Lancer depuis le dossier MUSAF cloné.
REM Prérequis : PHP 8.3, Composer, PostgreSQL (base "musaf"), Git
setlocal
set SRC=%~dp0
set DEST=%SRC%..\musaf-app
if exist "%DEST%" (echo Le dossier %DEST% existe deja & exit /b 1)
call composer create-project laravel/laravel "%DEST%" "^12.0" || exit /b 1
robocopy "%SRC%overlay" "%DEST%" /E /NFL /NDL /NJH /NJS
type "%SRC%env.musaf" >> "%DEST%\.env"
cd /d "%DEST%"
php artisan key:generate
echo.
echo ==> Ouvrez %DEST%\.env et mettez : DB_CONNECTION=pgsql DB_HOST=127.0.0.1 DB_PORT=5432 DB_DATABASE=musaf DB_USERNAME=postgres DB_PASSWORD=votre_mot_de_passe
echo ==> Puis : php artisan migrate:fresh --seed  ^&^&  php artisan serve
