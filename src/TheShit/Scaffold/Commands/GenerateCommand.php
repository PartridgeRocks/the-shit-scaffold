<?php

namespace TheShit\Scaffold\Commands;

use Illuminate\Console\Command;
use InvalidArgumentException;
use TheShit\Scaffold\Config\ScaffoldConfig;
use TheShit\Scaffold\Generators\BlueprintGenerator;

class GenerateCommand extends Command
{
    protected $signature = 'scaffold:generate {config : Path to the scaffold configuration JSON file} {--project= : Target project path (default: current directory)}';

    protected $description = 'Generate scaffolding from a JSON configuration file';

    public function handle(): int
    {
        $configPath = $this->argument('config');
        $projectPath = $this->option('project') ?? getcwd();

        // Validate config file exists
        if (!file_exists($configPath)) {
            $this->error("Config file not found: {$configPath}");
            return 1;
        }

        try {
            // Parse and validate config
            $this->info("Validating configuration...");
            $config = new ScaffoldConfig($configPath);

            // Generate code
            $this->info("Generating scaffolding...");
            $generator = new BlueprintGenerator($config, $projectPath);
            $result = $generator->generate();

            // Report results
            if ($result['status'] === 'success') {
                $this->reportSuccess($result);
                return 0;
            } else {
                $this->reportError($result);
                return 1;
            }
        } catch (InvalidArgumentException $e) {
            $this->error($e->getMessage());
            return 1;
        } catch (\Exception $e) {
            $this->error("Generation failed: {$e->getMessage()}");
            if ($this->option('verbose')) {
                $this->error($e->getTraceAsString());
            }
            return 1;
        }
    }

    /**
     * Report successful generation
     */
    private function reportSuccess(array $result): void
    {
        $this->newLine();
        $this->info("✅ Scaffolding generated successfully!");
        $this->newLine();

        // Group files by type
        $files = $result['files'] ?? [];
        $byType = $this->groupFilesByType($files);

        foreach ($byType as $type => $typeFiles) {
            $this->line("<fg=green>✅ " . ucfirst($type) . ": " . count($typeFiles) . "</>");
            foreach ($typeFiles as $file) {
                $this->line("   • {$file}");
            }
        }

        $this->newLine();
        $this->info("Total: " . count($files) . " files generated");
        $this->newLine();

        if (isset($result['message'])) {
            $this->line("<fg=cyan>ℹ️  {$result['message']}</>");
        }
    }

    /**
     * Report generation errors
     */
    private function reportError(array $result): void
    {
        $this->newLine();
        $this->error("❌ Scaffolding generation failed!");
        $this->newLine();

        if (isset($result['errors']) && !empty($result['errors'])) {
            foreach ($result['errors'] as $error) {
                $this->line("<fg=red>❌ {$error}</>");
            }
        }

        if (isset($result['message'])) {
            $this->line("<fg=yellow>{$result['message']}</>");
        }

        $this->newLine();
    }

    /**
     * Group files by type
     */
    private function groupFilesByType(array $files): array
    {
        $grouped = [
            'models' => [],
            'migrations' => [],
            'factories' => [],
            'tests' => [],
            'resources' => [],
            'other' => [],
        ];

        foreach ($files as $file) {
            if (str_contains($file, '/Models/')) {
                $grouped['models'][] = $file;
            } elseif (str_contains($file, '/migrations/')) {
                $grouped['migrations'][] = $file;
            } elseif (str_contains($file, '/Factories/')) {
                $grouped['factories'][] = $file;
            } elseif (str_contains($file, '/tests/')) {
                $grouped['tests'][] = $file;
            } elseif (str_contains($file, '/Resources/')) {
                $grouped['resources'][] = $file;
            } else {
                $grouped['other'][] = $file;
            }
        }

        // Remove empty groups
        return array_filter($grouped);
    }
}
