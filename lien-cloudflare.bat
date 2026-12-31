@echo off
setlocal
title Learning Analytics - lien Cloudflare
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
findstr /c:"trustProxies" bootstrap\app.php >nul
if errorlevel 1 goto old

set "APP_DEBUG=false"
call php artisan config:clear >nul
call php artisan migrate:status >nul 2>nul
if errorlevel 1 goto nodb

call :find
if defined CF goto ready
echo Installation de cloudflared...
winget install --id Cloudflare.cloudflared --accept-source-agreements --accept-package-agreements
call :find
if not defined CF goto nocf

:ready
echo.
echo Seule cette adresse pourra ouvrir le lien. Un code lui sera envoye.
set "MAIL="
set /p "MAIL=Adresse e-mail autorisee : "
if not defined MAIL goto ready

start "Serveur Learning Analytics" /min php artisan serve --host=127.0.0.1 --port=8765 --tries=1 --no-reload
timeout /t 4 /nobreak >nul
echo.
echo Cherchez l'adresse https://....trycloudflare.com ci-dessous.
echo Pour arreter : Ctrl+C ici, puis fermez la fenetre "Serveur Learning Analytics".
echo.
"%CF%" tunnel --url http://127.0.0.1:8765 --allowed-mail "%MAIL%"
goto end

:find
set "CF="
for /f "delims=" %%i in ('where cloudflared 2^>nul') do set "CF=%%i"
if defined CF exit /b 0
if exist "%ProgramFiles(x86)%\cloudflared\cloudflared.exe" set "CF=%ProgramFiles(x86)%\cloudflared\cloudflared.exe"
if exist "%ProgramFiles%\cloudflared\cloudflared.exe" set "CF=%ProgramFiles%\cloudflared\cloudflared.exe"
exit /b 0

:nophp
echo ERREUR : PHP introuvable. Ouvrez ce fichier depuis le terminal de Laragon ou ajoutez PHP au PATH.
goto end
:nofolder
echo ERREUR : placez ce fichier dans le dossier du projet, a cote du fichier "artisan".
goto end
:noenv
echo ERREUR : le fichier .env manque. Lancez d'abord demarrer.bat.
goto end
:novendor
echo ERREUR : lancez d'abord "composer install".
goto end
:old
echo ERREUR : version ancienne du projet. Recuperez la derniere version sur GitHub.
goto end
:nodb
echo ERREUR : base de donnees inaccessible. Demarrez MySQL et verifiez le fichier .env.
goto end
:nocf
echo ERREUR : cloudflared n'a pas pu etre installe. Fermez cette fenetre et relancez ce fichier.
goto end

:end
echo.
pause
