<?php

namespace TheShit\Scaffold\Commands;

use Illuminate\Console\Command;
use InvalidArgumentException;
use TheShit\Scaffold\Config\ScaffoldConfig;
use TheShit\Scaffold\Generators\BlueprintGenerator;

class WatchCommand extends Command
{
    protected $signature = 'scaffold:watch {config : Path to the scaffold configuration JSON file} {--project= : Target project path (default: current directory)} {--interval=3 : Polling interval in seconds}';

    protected $description = 'Watch a configuration file and regenerate on changes';

    private array $previousFiles = [];

    public function handle(): int
    {
        $configPath = $this->argument('config');
        $projectPath = $this->option('project') ?? getcwd();
        $interval = (int) $this->option('interval');

        if (!file_exists($configPath)) {
            $this->error("Config file not found: {$configPath}");
            return 1;
        }

        $this->info("Watching: {$configPath}");
        $this->info("Project: {$projectPath}");
        $this->info("Interval: {$interval}s");
        $this->line("Press Ctrl+C to stop.\n");

        $lastModified = filemtime($configPath);

        while (true) {
            sleep($interval);

            $currentModified = filemtime($configPath);

            if ($currentModified !== $lastModified) {
                $this->line("\n[" . date('H:i:s') . "] Config changed, regenerating...");

                try {
                    $config = new ScaffoldConfig($configPath);
                    $config->validate();

                    $generator = new BlueprintGenerator($config, $projectPath);
                    $result = $generator->generate();

                    if ($result['status'] === 'success') {
                        $generatedCount = count($result['files'] ?? []);
                        $this->info("✓ Generated {$generatedCount} files");

                        $this->outputFileDiff($result['files'] ?? []);
                    } else {
                        $this->error("✗ Generation failed: {$result['message']}");
                    }

                    $lastModified = $currentModified;
                } catch (InvalidArgumentException $e) {
                    $this->error("Validation failed: {$e->getMessage()}");
                } catch (\Exception $e) {
                    $this->error("Error: {$e->getMessage()}");
                }
            }
        }
    }

    private function outputFileDiff(array $files): void
    {
        $newFiles = array_diff_key(array_flip(array_keys($files)), array_flip(array_keys($this->previousFiles)));
        $deletedFiles = array_diff_key($this->previousFiles, array_flip(array_keys($files)));

        if (!empty($newFiles)) {
            $this->line("  <fg=green>+</> " . implode(", ", array_keys($newFiles)));
        }

        if (!empty($deletedFiles)) {
            $this->line("  <fg=red>-</> " . implode(", ", array_keys($deletedFiles)));
        }

        $this->previousFiles = array_flip(array_keys($files));
    }
}
