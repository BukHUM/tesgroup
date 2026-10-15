@echo off
setlocal EnableExtensions
REM Windows fallback when Git invokes .cmd hooks / cmd.exe deploy path.
for /f "delims=" %%i in ('git rev-parse --show-toplevel 2^>nul') do set "ROOT=%%i"
if not defined ROOT exit /b 0
cd /d "%ROOT%" || exit /b 0

set "LOG=%ROOT%\storage\logs\deploy-manifest-hook.log"
if not exist "%ROOT%\storage\logs" mkdir "%ROOT%\storage\logs" >nul 2>&1

set "PHP="
if defined DEPLOY_PHP if exist "%DEPLOY_PHP%" set "PHP=%DEPLOY_PHP%"
if not defined PHP if exist "%ROOT%\scripts\git-hooks\.php-cli" (
  set /p PHP=<"%ROOT%\scripts\git-hooks\.php-cli"
)
if not defined PHP set "PHP=php"

"%PHP%" "%ROOT%\artisan" deploy:write-manifest >> "%LOG%" 2>&1
exit /b 0
