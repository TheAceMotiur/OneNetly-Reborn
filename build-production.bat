@echo off
setlocal EnableExtensions EnableDelayedExpansion
title OneNetly production build

rem ---------------------------------------------------------------------------
rem  Builds a production-ready zip for manual upload to HestiaCP.
rem
rem  The archive holds the whole application tree - root .htaccess, app code,
rem  public/, production vendor/ and the compiled Vite build - so it is
rem  extracted directly inside the site's public_html folder.
rem
rem  Usage:  build-production.bat
rem  Output: builds\onenetly-production-<timestamp>.zip
rem ---------------------------------------------------------------------------

cd /d "%~dp0"
set "ROOT=%CD%"
set "STAGE=%TEMP%\onenetly-release"
set "VERIFY=%TEMP%\onenetly-verify"
set "OUTDIR=%ROOT%\builds"
set "FAILED=0"

echo.
echo === 1/6  Checking tools ===
where php >nul 2>nul || goto :no_php
where composer >nul 2>nul || goto :no_composer
where npm >nul 2>nul || goto :no_npm
where powershell >nul 2>nul || goto :no_powershell
if not exist "%ROOT%\.env.example" goto :no_env_example
if not exist "%ROOT%\.htaccess" goto :no_root_htaccess
echo      php, composer, npm and powershell found.

echo.
echo === 2/6  Compiling frontend assets (npm run build) ===
call npm run build
if errorlevel 1 goto :build_failed
if not exist "%ROOT%\public\build\manifest.json" goto :build_failed

echo.
echo === 3/6  Staging a clean copy of the project ===
if exist "%STAGE%" rmdir /s /q "%STAGE%"
mkdir "%STAGE%" || goto :stage_failed
robocopy "%ROOT%" "%STAGE%" /E /NFL /NDL /NJH /NJS /NP ^
  /XD "%ROOT%\.git" "%ROOT%\.github" "%ROOT%\.ai" "%ROOT%\node_modules" "%ROOT%\vendor" ^
      "%ROOT%\tests" "%ROOT%\builds" "%ROOT%\storage" "%ROOT%\public\build" "%ROOT%\public\storage" ^
      "%ROOT%\bootstrap\cache" "%ROOT%\bootstrap\ssr" ^
      "%ROOT%\.vscode" "%ROOT%\.idea" "%ROOT%\.fleet" "%ROOT%\.nova" "%ROOT%\.zed" ^
      "%ROOT%\.cloud-attachments" "%ROOT%\.freebuff" "%ROOT%\WhatsMine project" >nul
if errorlevel 8 goto :stage_failed

rem  Local-only files that must never reach the server.
del /q "%STAGE%\.env" 2>nul
del /q "%STAGE%\.env.backup" 2>nul
del /q "%STAGE%\.env.production" 2>nul
del /q "%STAGE%\.env.local" 2>nul
del /q "%STAGE%\.env.testing" 2>nul
del /q "%STAGE%\phpunit.xml" 2>nul
del /q "%STAGE%\.phpunit.result.cache" 2>nul
del /q "%STAGE%\public\hot" 2>nul
del /q "%STAGE%\public\fonts-manifest.dev.json" 2>nul
del /q "%STAGE%\database\database.sqlite" 2>nul
del /q "%STAGE%\build-production.bat" 2>nul
del /q "%STAGE%\AGENTS.md" 2>nul
del /q "%STAGE%\CLAUDE.md" 2>nul
del /q "%STAGE%\boost.json" 2>nul
if exist "%STAGE%\storage" rmdir /s /q "%STAGE%\storage"

rem  Empty storage skeleton (directories plus their .gitignore placeholders).
robocopy "%ROOT%\storage" "%STAGE%\storage" /E /XF * /NFL /NDL /NJH /NJS /NP >nul
robocopy "%ROOT%\storage" "%STAGE%\storage" .gitignore /S /NFL /NDL /NJH /NJS /NP >nul
if not exist "%STAGE%\storage\framework\views" mkdir "%STAGE%\storage\framework\views"
if not exist "%STAGE%\storage\framework\cache\data" mkdir "%STAGE%\storage\framework\cache\data"
if not exist "%STAGE%\storage\framework\sessions" mkdir "%STAGE%\storage\framework\sessions"
if not exist "%STAGE%\storage\logs" mkdir "%STAGE%\storage\logs"
if not exist "%STAGE%\storage\app\public" mkdir "%STAGE%\storage\app\public"

robocopy "%ROOT%\public\build" "%STAGE%\public\build" /E /NFL /NDL /NJH /NJS /NP >nul
if not exist "%STAGE%\public\build\manifest.json" goto :stage_failed
if not exist "%STAGE%\bootstrap\cache" mkdir "%STAGE%\bootstrap\cache"

echo.
echo === 4/6  Installing production PHP dependencies (no dev packages) ===
pushd "%STAGE%"
call composer install --no-dev --prefer-dist --no-interaction --optimize-autoloader
if errorlevel 1 (popd & goto :composer_failed)
popd
if not exist "%STAGE%\vendor\autoload.php" goto :composer_failed
if not exist "%STAGE%\bootstrap\cache\packages.php" (
  pushd "%STAGE%"
  call php artisan package:discover --ansi
  if errorlevel 1 (popd & goto :composer_failed)
  popd
)

echo.
echo === 5/6  Creating the zip archive ===
for /f %%i in ('powershell -NoProfile -Command "Get-Date -Format yyyyMMdd-HHmm"') do set "STAMP=%%i"
if not exist "%OUTDIR%" mkdir "%OUTDIR%"
set "ZIP=%OUTDIR%\onenetly-production-%STAMP%.zip"
rem  Entries are written explicitly so they use forward slashes (zip spec and
rem  Linux extractors); directory helpers would store Windows backslashes.
powershell -NoProfile -ExecutionPolicy Bypass -Command "$ErrorActionPreference='Stop'; Add-Type -AssemblyName System.IO.Compression; Add-Type -AssemblyName System.IO.Compression.FileSystem; $src='%STAGE%'; $zip='%ZIP%'; if (Test-Path -LiteralPath $zip) { Remove-Item -LiteralPath $zip -Force }; $fs=[IO.File]::Open($zip, [IO.FileMode]::CreateNew); $archive=New-Object IO.Compression.ZipArchive($fs, [IO.Compression.ZipArchiveMode]::Create); Push-Location -LiteralPath $src; $base=(Get-Location).Path; $names=Get-ChildItem -Recurse -File -Force -Name; foreach ($name in $names) { $entry=$name.Replace([string][char]92, '/'); [void][IO.Compression.ZipFileExtensions]::CreateEntryFromFile($archive, (Join-Path $base $name), $entry, [IO.Compression.CompressionLevel]::Optimal) }; Pop-Location; $archive.Dispose(); $fs.Dispose(); Write-Host ('     files: ' + $names.Count); Write-Host ('     size: ' + [math]::Round((Get-Item -LiteralPath $zip).Length / 1MB, 1) + ' MB')"
if errorlevel 1 goto :zip_failed

echo.
echo === 6/6  Verifying the archive ===
if exist "%VERIFY%" rmdir /s /q "%VERIFY%"
powershell -NoProfile -ExecutionPolicy Bypass -Command "$ErrorActionPreference='Stop'; Add-Type -AssemblyName System.IO.Compression.FileSystem; [System.IO.Compression.ZipFile]::ExtractToDirectory('%ZIP%', '%VERIFY%')"
if errorlevel 1 goto :zip_failed
for %%f in (artisan .htaccess .env.example composer.json composer.lock public\index.php public\install.php public\.htaccess public\build\manifest.json vendor\autoload.php bootstrap\cache\packages.php storage\framework\views) do (
  if not exist "%VERIFY%\%%f" (
    echo      MISSING: %%f
    set "FAILED=1"
  )
)
if exist "%VERIFY%\.env" (
  echo      LEAK: .env was packaged
  set "FAILED=1"
)
if exist "%VERIFY%\node_modules" (
  echo      LEAK: node_modules was packaged
  set "FAILED=1"
)
if exist "%VERIFY%\tests" (
  echo      LEAK: tests was packaged
  set "FAILED=1"
)

if exist "%STAGE%" rmdir /s /q "%STAGE%"
if exist "%VERIFY%" rmdir /s /q "%VERIFY%"

if "%FAILED%"=="1" goto :verify_failed

echo.
echo Done: %ZIP%
echo.
echo Next step: upload the zip with HestiaCP File Manager into
echo   /home/TheAceMotiur/web/onenetly.com/public_html
echo extract it there, then open https://onenetly.com/install.php and finish the wizard.
echo Your existing .env on the server is not touched by this archive.
start "" "%OUTDIR%"
exit /b 0

:no_php
echo ERROR: php was not found on PATH.
exit /b 1
:no_composer
echo ERROR: composer was not found on PATH.
exit /b 1
:no_npm
echo ERROR: npm was not found on PATH.
exit /b 1
:no_powershell
echo ERROR: powershell was not found on PATH.
exit /b 1
:no_env_example
echo ERROR: .env.example is missing; the installer needs it.
exit /b 1
:no_root_htaccess
echo ERROR: the root .htaccess is missing; production needs it to reach public/.
exit /b 1
:build_failed
echo ERROR: npm run build failed.
exit /b 1
:stage_failed
echo ERROR: staging the project failed.
exit /b 1
:composer_failed
echo ERROR: composer install --no-dev failed.
exit /b 1
:zip_failed
echo ERROR: creating or verifying the zip failed.
exit /b 1
:verify_failed
echo ERROR: the archive is incomplete - see MISSING/LEAK lines above.
exit /b 1
