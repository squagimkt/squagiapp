<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\VersionService;

class CheckVersionCommand extends Command
{
    protected $signature = 'app:check-version';
    protected $description = 'Check application version based on git commits';

    public function handle(): void
    {
        $info = VersionService::getVersionInfo();
        
        $this->info('=== Application Version Info ===');
        $this->info('Version: ' . $info['version']);
        $this->info('Full Version: ' . $info['full_version']);
        $this->info('================================');

        // Check git command availability
        $this->info("\n=== Git Command Check ===");
        if (function_exists('shell_exec')) {
            $this->info('✓ shell_exec: Available');
        } else {
            $this->warn('✗ shell_exec: Not available');
        }

        if (function_exists('exec')) {
            $this->info('✓ exec: Available');
        } else {
            $this->warn('✗ exec: Not available');
        }

        if (function_exists('passthru')) {
            $this->info('✓ passthru: Available');
        } else {
            $this->warn('✗ passthru: Not available');
        }

        $disabled = explode(',', ini_get('disable_functions'));
        if (in_array('shell_exec', $disabled)) {
            $this->warn('✗ shell_exec: Disabled in php.ini');
        }

        // Check .git directory
        $gitPath = base_path('.git');
        if (is_dir($gitPath)) {
            $this->info('✓ .git directory: Found');
        } else {
            $this->warn('✗ .git directory: Not found');
        }
    }
}
