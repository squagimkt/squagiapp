#!/usr/bin/env pwsh
<#
.SYNOPSIS
Atualiza a versão da aplicação no .env baseado no número de commits

.DESCRIPTION
Executa: pwsh scripts/update-version.ps1

.EXAMPLE
pwsh scripts/update-version.ps1
#>

# Cores para output
$Colors = @{
    Success = 'Green'
    Error = 'Red'
    Info = 'Cyan'
    Warning = 'Yellow'
}

function Write-Success {
    param([string]$Message)
    Write-Host $Message -ForegroundColor $Colors.Success
}

function Write-Error {
    param([string]$Message)
    Write-Host $Message -ForegroundColor $Colors.Error
}

function Write-Info {
    param([string]$Message)
    Write-Host $Message -ForegroundColor $Colors.Info
}

# Get script directory
$scriptDir = Split-Path -Parent $MyInvocation.MyCommand.Path
$projectRoot = Split-Path -Parent $scriptDir
$envFile = Join-Path $projectRoot '.env'

Write-Host ""
Write-Host "=== Atualizador de Versão do SQUAGI ===" -ForegroundColor Cyan
Write-Host ""

# Get commit count
Write-Info "📊 Contando commits do repositório..."

try {
    Push-Location $projectRoot -ErrorAction Stop
    $commitCount = git rev-list --count HEAD 2>$null
    Pop-Location
    
    if (-not $commitCount -or $commitCount -eq 0) {
        Write-Error "❌ Não foi possível contar commits. Verifique se git está instalado."
        exit 1
    }
    
    $commitCount = [int]$commitCount
} catch {
    Write-Error "❌ Erro ao executar git: $_"
    exit 1
}

Write-Success "✅ Commits encontrados: $commitCount"

# Format version: X.Y.Z from first 3 digits
$commitStr = $commitCount.ToString()
$parts = $commitStr.ToCharArray()

$major = if ($parts.Count -gt 0) { $parts[0] } else { '0' }
$minor = if ($parts.Count -gt 1) { $parts[1] } else { '0' }
$patch = if ($parts.Count -gt 2) { $parts[2] } else { '0' }

$version = "$major.$minor.$patch"

Write-Info "📌 Versão formatada: $version`n"

# Update .env file
Write-Info "💾 Atualizando arquivo .env..."

if (-not (Test-Path $envFile)) {
    Write-Error "❌ Arquivo .env não encontrado em: $envFile"
    exit 1
}

try {
    $content = Get-Content $envFile -Raw
    
    if ($content -match "^APP_VERSION=") {
        # Update existing line
        $content = $content -replace "^APP_VERSION=.*$", "APP_VERSION=$version", 'MultilineInput'
        Write-Host "✏️  Atualizando APP_VERSION=$version"
    } else {
        # Add new line
        if (-not $content.EndsWith("`n")) {
            $content += "`n"
        }
        $content += "APP_VERSION=$version`n"
        Write-Host "➕ Adicionando APP_VERSION=$version"
    }
    
    Set-Content $envFile -Value $content -Encoding UTF8 -NoNewline
    
    Write-Host ""
    Write-Success "✅ Versão atualizada com sucesso!"
    Write-Success "   APP_VERSION=$version"
    Write-Host ""
    Write-Info "💡 A nova versão será carregada na próxima requisição HTTP."
    Write-Host ""
    
} catch {
    Write-Error "❌ Erro ao atualizar .env: $_"
    exit 1
}

exit 0
