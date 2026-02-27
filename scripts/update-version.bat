@echo off
REM Atualizador de Versao do SQUAGI
REM Uso: update-version.bat

setlocal enabledelayedexpansion
cd /d "%~dp0.."

echo.
echo === Atualizador de Versao do SQUAGI ===
echo.

REM Get commit count using git
echo PS Contando commits do repositorio...

for /f %%A in ('git rev-list --count HEAD 2^>nul') do set "commitCount=%%A"

if not defined commitCount (
    echo XX Nao foi possivel contar commits. Verifique se git esta instalado.
    pause
    exit /b 1
)

echo OK Commits encontrados: !commitCount!

REM Format version: X.Y.Z from first 3 digits
set "str=!commitCount!"
set "major=!str:~0,1!"
set "minor=!str:~1,1!"
set "patch=!str:~2,1!"

if not defined major set "major=0"
if not defined minor set "minor=0"
if not defined patch set "patch=0"

set "version=!major!.!minor!.!patch!"

echo PN Versao formatada: !version!
echo.

REM Teste se arquivo .env existe
if not exist ".env" (
    echo XX Arquivo .env nao encontrado
    pause
    exit /b 1
)

echo P$ Atualizando arquivo .env...

REM Se encontrar APP_VERSION, substitui; caso contrario, adiciona
setlocal
for /F %%A in ('findstr /c:"APP_VERSION=" ".env"') do (
    set "found=1"
)
endlocal & if "%found%"=="1" (
    REM Usar PowerShell para substituir a linha
    powershell -NoProfile -Command "$path = '.env'; $content = Get-Content $path -Raw; $content = $content -replace 'APP_VERSION=.*', 'APP_VERSION=!version!'; $content | Set-Content $path -NoNewline -Force"
    echo.UP Atualizando APP_VERSION=!version!
) else (
    REM Adicionar no final do arquivo
    echo APP_VERSION=!version!>> ".env"
    echo.PH Adicionando APP_VERSION=!version!
)

echo.
echo OK Versao atualizada com sucesso!
echo    APP_VERSION=!version!
echo.
echo PS A nova versao sera carregada na proxima requisicao HTTP.
echo.

pause
endlocal
exit /b 0
