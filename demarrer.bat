@echo off
setlocal
title Learning Analytics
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

if exist .env goto envok
copy .env.example .env >nul
php artisan key:generate --force >nul
:envok
php artisan config:clear >nul
php artisan view:clear >nul

echo Preparation de la base de donnees...
php artisan migrate --seed --force
if errorlevel 1 goto nodb
php artisan db:seed --class=DemoSeeder --force >nul 2>nul
if errorlevel 1 (echo Donnees deja presentes : elles sont conservees.) else (echo Donnees de demonstration creees.)

echo.
echo Adresse      : http://127.0.0.1:8000
echo Compte       : responsable@demo.test
echo Mot de passe : password
echo Laissez cette fenetre ouverte. Pour arreter : Ctrl+C.
echo.
start "" /b cmd /d /c "timeout /t 4 /nobreak >nul & start http://127.0.0.1:8000"
php artisan serve --host=127.0.0.1 --port=8000 --tries=1 --no-reload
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
