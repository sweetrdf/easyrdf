@echo off
setlocal enabledelayedexpansion

for /f "delims=" %%v in ('php -r "echo PHP_VERSION;"') do set "PHP_VERSION=%%v"

REM Composer 2.9 and newer refuses to install package versions with known security
REM advisories. All versions of the dev dependency laminas/laminas-http which
REM support PHP 8.0 are affected, fixed versions require PHP 8.1 or newer.
REM We only need it to test our code against it, so allow these versions.
REM Kept outside of the if block, because parentheses in comments break it.

if "%PHP_VERSION:~0,3%"=="8.0" (
    echo PHP 8.0 found adapt composer.json ...

    powershell -NoProfile -Command ^
      "(Get-Content composer.json) -replace '\"sweetrdf/json-ld\":.*', '\"ml/json-ld\": \"^1.2\"' | Set-Content composer.json"

    call composer config audit.block-insecure false

    echo composer.json adapted
)
