<?php

namespace App\Services;

class VersionService
{
    /**
     * Get the application version from .env (APP_VERSION)
     * Should be updated by running: php scripts/update-version.php
     */
    public static function getVersion(): string
    {
        $version = config('app.version');
        
        if (empty($version)) {
            return '0.0.0';
        }

        return $version;
    }

    /**
     * Get the full version string for display
     */
    public static function getFullVersion(): string
    {
        return 'Versão: ' . self::getVersion();
    }

    /**
     * Get detailed version info
     */
    public static function getVersionInfo(): array
    {
        return [
            'version' => self::getVersion(),
            'full_version' => self::getFullVersion(),
        ];
    }

    /**
     * Format commit count para versão X.Y.Z
     * Ex: 541 -> 5.4.1, 1234 -> 1.2.3
     * (Usado pelo script de atualização)
     */
    public static function formatCommitToVersion(int $commitCount): string
    {
        if ($commitCount === 0) {
            return '0.0.0';
        }

        $commitStr = (string) $commitCount;
        $parts = str_split($commitStr);

        // Get first 3 parts
        $major = $parts[0] ?? '0';
        $minor = $parts[1] ?? '0';
        $patch = $parts[2] ?? '0';

        return "{$major}.{$minor}.{$patch}";
    }
}
