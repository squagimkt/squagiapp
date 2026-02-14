<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Lead;
use App\Models\LeadStage;
use App\Models\LeadSource;

class CreateLeadsForAllStages extends Command
{
    protected $signature = 'create:leads-for-stages {--count=50}';
    protected $description = 'Create a specified number of leads for each lead stage';

    public function handle()
    {
        $count = (int) $this->option('count');
        
        $this->info("=== CREATING LEADS FOR ALL STAGES ===");
        $this->newLine();

        // Get all stages
        $stages = LeadStage::all();
        
        if ($stages->isEmpty()) {
            $this->error('No lead stages found');
            return;
        }

        // Get first source or create one
        $source = LeadSource::first();
        if (!$source) {
            $this->error('No lead sources found');
            return;
        }

        $totalCreated = 0;

        foreach ($stages as $stage) {
            $this->line("Creating {$count} leads for stage: <fg=cyan>{$stage->name}</>");
            
            for ($i = 1; $i <= $count; $i++) {
                $timestamp = time();
                $rand = rand(1000, 9999);
                
                Lead::create([
                    'first_name' => fake()->firstName(),
                    'last_name' => fake()->lastName(),
                    'email' => "lead-{$timestamp}-{$rand}-{$i}@example.com",
                    'phone' => fake()->phoneNumber(),
                    'stage_id' => $stage->id,
                    'source_id' => $source->id,
                    'company_name' => fake()->company(),
                    'lead_cost' => rand(50, 500),
                ]);

                if ($i % 10 === 0) {
                    $this->line("  ✓ Created {$i}/{$count}");
                }
                $totalCreated++;
            }
            
            $this->line("  ✓ Stage <fg=green>{$stage->name}</> completed ({$count} leads)");
            $this->newLine();
        }

        $this->newLine();
        $this->info("✅ SUCCESS: Created {$totalCreated} leads total");
        $this->line("Stages processed: {$stages->count()}");
        $this->line("Leads per stage: {$count}");
    }
}
