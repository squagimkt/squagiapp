#!/usr/bin/env php
<?php

/**
 * Script para atualizar a versão da aplicação no .env
 * Baseado no número de commits do repositório Git
 * 
 * Uso: php scripts/update-version.php
 */

$basePath = dirname(__DIR__);
$envFile = $basePath . '/.env';

// Função para obter o número de commits
function getCommitCount()
{
    try {
        // Tenta shell_exec
        if (function_exists('shell_exec') && !in_array('shell_exec', explode(',', ini_get('disable_functions')))) {
            $output = @shell_exec('git rev-list --count HEAD 2>/dev/null');
            if ($output !== null && $output !== false) {
                $count = (int) trim($output);
                if ($count > 0) {
                    return $count;
                }
            }
        }

        // Tenta exec
        if (function_exists('exec') && !in_array('exec', explode(',', ini_get('disable_functions')))) {
            $output = [];
            @exec('git rev-list --count HEAD 2>/dev/null', $output);
            if (!empty($output)) {
                $count = (int) $output[0];
                if ($count > 0) {
                    return $count;
                }
            }
        }

        return 0;
    } catch (Exception $e) {
        return 0;
    }
}

// Função para formatar versão X.Y.Z
function formatVersion($commitCount)
{
    if ($commitCount === 0) {
        return '0.0.0';
    }

    $commitStr = (string) $commitCount;
    $parts = str_split($commitStr);

    $major = $parts[0] ?? '0';
    $minor = $parts[1] ?? '0';
    $patch = $parts[2] ?? '0';

    return "{$major}.{$minor}.{$patch}";
}

// Função para atualizar o .env
function updateEnvFile($envFile, $key, $value)
{
    if (!file_exists($envFile)) {
        echo "❌ Arquivo .env não encontrado em: $envFile\n";
        return false;
    }

    // Ler o arquivo
    $content = file_get_contents($envFile);

    // Procurar a chave existente
    $pattern = "/^{$key}=(.*)$/m";

    if (preg_match($pattern, $content)) {
        // Atualizar a linha existente
        $content = preg_replace($pattern, "{$key}={$value}", $content);
        echo "✏️  Atualizando {$key}={$value}\n";
    } else {
        // Adicionar nova linha ao final
        if (!str_ends_with($content, "\n")) {
            $content .= "\n";
        }
        $content .= "{$key}={$value}\n";
        echo "➕ Adicionando {$key}={$value}\n";
    }

    // Salvar o arquivo
    if (file_put_contents($envFile, $content) !== false) {
        return true;
    }

    return false;
}

// Main
echo "=== Atualizador de Versão do SQUAGI ===\n\n";

// Obter número de commits
echo "📊 Contando commits do repositório...\n";
$commitCount = getCommitCount();

if ($commitCount === 0) {
    echo "❌ Não foi possível contar commits. Verifique se git está instalado e configurado.\n";
    exit(1);
}

echo "✅ Commits encontrados: {$commitCount}\n";

// Formatar versão
$version = formatVersion($commitCount);
echo "📌 Versão formatada: {$version}\n\n";

// Atualizar .env
echo "💾 Atualizando arquivo .env...\n";
if (updateEnvFile($envFile, 'APP_VERSION', $version)) {
    echo "\n✅ Versão atualizada com sucesso!\n";
    echo "   APP_VERSION={$version}\n";
    echo "\n💡 A nova versão será carregada na próxima requisição HTTP.\n";
    exit(0);
} else {
    echo "\n❌ Erro ao atualizar o arquivo .env\n";
    exit(1);
}
