<?php

namespace App\Console\Commands;

use App\Services\AiEventPlanner;
use Illuminate\Console\Command;

/**
 * Peace/server check: which free AI providers are connected.
 * Names and models only — never prints a key.
 *   php artisan soirra:ai-check
 */
class CheckAiPlanner extends Command
{
    protected $signature = 'soirra:ai-check';

    protected $description = 'Show which free AI planner providers are connected (no keys printed)';

    public function handle(AiEventPlanner $planner): int
    {
        $connected = $planner->connectedProviders();

        foreach (['gemini', 'groq', 'openrouter', 'lovable'] as $name) {
            $model = config("services.{$name}.model");
            $this->line(in_array($name, $connected, true)
                ? "✓ {$name} connected · model {$model}"
                : "– {$name} not connected");
        }

        $this->newLine();
        $this->line($connected
            ? 'AI planner will try: '.implode(' → ', $connected).' → smart template.'
            : 'No AI key yet: planner still builds the full smart-template plan. Add one free key (docs/AI-PLANNER.md), then run: php artisan config:clear');

        return self::SUCCESS;
    }
}
