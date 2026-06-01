<?php

namespace TheShit\Scaffold\Commands;

use Illuminate\Console\Command;
use InvalidArgumentException;
use TheShit\Scaffold\Config\ScaffoldConfig;

class ValidateCommand extends Command
{
    protected $signature = 'scaffold:validate {config : Path to the scaffold configuration JSON file}';

    protected $description = 'Validate a scaffold configuration file';

    public function handle(): int
    {
        $configPath = $this->argument('config');

        if (!file_exists($configPath)) {
            $this->error("Config file not found: {$configPath}");
            return 1;
        }

        try {
            $this->info("Validating configuration...");
            $config = new ScaffoldConfig($configPath);
            $config->validate();

            $models = $config->getModels();
            $this->info("\n✓ Configuration is valid!");
            $this->line("Models defined: " . count($models));

            $headers = ['Model', 'Columns', 'Relationships'];
            $rows = [];

            foreach ($models as $modelName => $modelDef) {
                $columnCount = count($modelDef['columns'] ?? []);
                $relationshipCount = count($modelDef['relationships'] ?? []);
                $rows[] = [$modelName, $columnCount, $relationshipCount];
            }

            $this->table($headers, $rows);

            return 0;
        } catch (InvalidArgumentException $e) {
            $this->error("✗ Validation failed:");
            $this->error($e->getMessage());
            return 1;
        } catch (\Exception $e) {
            $this->error("Error: {$e->getMessage()}");
            return 1;
        }
    }
}
