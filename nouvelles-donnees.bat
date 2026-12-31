@echo off
setlocal
title Learning Analytics - nouvelles donnees
cd /d "%~dp0"

where php >nul 2>nul
if errorlevel 1 goto nophp
if not exist artisan goto nofolder
if not exist vendor\autoload.php goto novendor
php outils\verifier.php >nul 2>nul
if errorlevel 1 php outils\verifier.php --activer >nul 2>nul
if exist storage\app\php-ini\extensions.ini set "PHP_INI_SCAN_DIR=%~dp0storage\app\php-ini"
php outils\verifier.php
if errorlevel 1 goto end
if not exist .env goto noenv
echo Ce fichier EFFACE toute la base du projet et recree les donnees fictives a la date du jour.
set "OK="
set /p "OK=Tapez OUI pour continuer : "
if /i not "%OK%"=="OUI" goto end
php artisan migrate:fresh --seed --force
if errorlevel 1 goto nodb
php artisan db:seed --class=DemoSeeder --force
if errorlevel 1 goto nodb
echo.
echo Termine. Lancez maintenant demarrer.bat.
goto end
:noenv
echo ERREUR : lancez d'abord demarrer.bat.
goto end

:nophp
echo ERREUR : PHP introuvable. Installez XAMPP ou Laragon, puis ajoutez PHP au PATH.
goto end
:nofolder
echo ERREUR : ce fichier doit rester dans le dossier du projet, a cote du fichier "artisan".
echo Si vous l'avez ouvert depuis le zip, faites d'abord "Extraire tout".
goto end
:novendor
echo ERREUR : lancez d'abord "composer install".
goto end
:nodb
echo ERREUR : base de donnees inaccessible.
echo Demarrez MySQL dans XAMPP ou Laragon, puis relancez ce fichier.
echo Si root a un mot de passe, ecrivez-le dans .env, ligne DB_PASSWORD.
goto end

:end
echo.
pause
