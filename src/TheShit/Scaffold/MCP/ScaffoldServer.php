<?php

namespace TheShit\Scaffold\MCP;

use TheShit\Scaffold\Config\ScaffoldConfig;
use TheShit\Scaffold\Generators\BlueprintGenerator;
use InvalidArgumentException;

/**
 * MCP Server for the Scaffold tool
 *
 * Exposes three tools:
 * - generate(config, project_path?)
 * - validate(config)
 * - list_generators()
 */
class ScaffoldServer
{
    private array $tools = [];

    public function __construct()
    {
        $this->registerTools();
    }

    /**
     * Register available tools
     */
    private function registerTools(): void
    {
        $this->tools = [
            [
                'name' => 'generate',
                'description' => 'Generate code scaffolding from a JSON configuration',
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => [
                        'config' => [
                            'type' => 'string',
                            'description' => 'JSON configuration string or file path',
                        ],
                        'project_path' => [
                            'type' => 'string',
                            'description' => 'Target project path (optional, defaults to current directory)',
                        ],
                    ],
                    'required' => ['config'],
                ],
            ],
            [
                'name' => 'validate',
                'description' => 'Validate a scaffold configuration without generating code',
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => [
                        'config' => [
                            'type' => 'string',
                            'description' => 'JSON configuration string or file path',
                        ],
                    ],
                    'required' => ['config'],
                ],
            ],
            [
                'name' => 'list_generators',
                'description' => 'List available code generators and their capabilities',
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => [],
                ],
            ],
        ];
    }

    /**
     * Get all available tools
     */
    public function getTools(): array
    {
        return $this->tools;
    }

    /**
     * Execute a tool
     */
    public function executeTool(string $toolName, array $input): array
    {
        return match ($toolName) {
            'generate' => $this->generate($input),
            'validate' => $this->validate($input),
            'list_generators' => $this->listGenerators($input),
            default => [
                'status' => 'error',
                'message' => "Unknown tool: {$toolName}",
            ],
        };
    }

    /**
     * Tool: generate(config, project_path?)
     *
     * @param array{config: string, project_path?: string} $input
     */
    private function generate(array $input): array
    {
        try {
            $configInput = $input['config'] ?? null;
            if (!$configInput) {
                return [
                    'status' => 'error',
                    'message' => 'Missing required parameter: config',
                ];
            }

            $projectPath = $input['project_path'] ?? getcwd();

            // Parse config (handle both JSON string and file path)
            $config = $this->parseConfig($configInput);

            // Validate
            try {
                $config->validate();
            } catch (InvalidArgumentException $e) {
                return [
                    'status' => 'error',
                    'message' => 'Config validation failed',
                    'errors' => [explode("\n", $e->getMessage())],
                ];
            }

            // Generate
            $generator = new BlueprintGenerator($config, $projectPath);
            $result = $generator->generate();

            return $result;
        } catch (InvalidArgumentException $e) {
            return [
                'status' => 'error',
                'message' => $e->getMessage(),
            ];
        } catch (\Exception $e) {
            return [
                'status' => 'error',
                'message' => 'Unexpected error: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Tool: validate(config)
     *
     * @param array{config: string} $input
     */
    private function validate(array $input): array
    {
        try {
            $configInput = $input['config'] ?? null;
            if (!$configInput) {
                return [
                    'valid' => false,
                    'errors' => ['Missing required parameter: config'],
                ];
            }

            // Parse config
            $config = $this->parseConfig($configInput);

            // Validate
            try {
                $config->validate();
                return [
                    'valid' => true,
                    'errors' => [],
                    'message' => 'Configuration is valid',
                ];
            } catch (InvalidArgumentException $e) {
                $errors = $this->parseValidationErrors($e->getMessage());
                return [
                    'valid' => false,
                    'errors' => $errors,
                ];
            }
        } catch (InvalidArgumentException $e) {
            return [
                'valid' => false,
                'errors' => [$e->getMessage()],
            ];
        }
    }

    /**
     * Tool: list_generators()
     */
    private function listGenerators(array $input): array
    {
        return [
            'status' => 'success',
            'generators' => [
                [
                    'name' => 'blueprint',
                    'description' => 'Laravel Blueprint code generator',
                    'types' => ['model', 'migration', 'factory', 'test', 'resource'],
                    'supported_resource_types' => ['filament', 'inertia', 'api'],
                    'version' => '2.0+',
                ],
            ],
            'supported_column_types' => [
                'text' => ['string', 'text', 'longText', 'email', 'url', 'uuid', 'ulid'],
                'numeric' => ['integer', 'bigInteger', 'tinyInteger', 'smallInteger', 'decimal', 'float', 'double'],
                'boolean' => ['boolean', 'enum'],
                'datetime' => ['date', 'dateTime', 'timestamp', 'time', 'year'],
                'special' => ['json', 'jsonb', 'binary', 'ipAddress', 'macAddress', 'foreignId'],
            ],
            'supported_relationships' => ['belongsTo', 'hasMany', 'hasOne', 'belongsToMany'],
        ];
    }

    /**
     * Parse config from string or file path
     */
    private function parseConfig(string $configInput): ScaffoldConfig
    {
        // Try to parse as JSON first
        if (str_starts_with(trim($configInput), '{')) {
            try {
                json_decode($configInput, true, flags: JSON_THROW_ON_ERROR);
                return new ScaffoldConfig(json_decode($configInput, true));
            } catch (\JsonException $e) {
                throw new InvalidArgumentException("Invalid JSON: {$e->getMessage()}");
            }
        }

        // Otherwise treat as file path
        if (!file_exists($configInput)) {
            throw new InvalidArgumentException("Config file not found: {$configInput}");
        }

        return new ScaffoldConfig($configInput);
    }

    /**
     * Parse validation errors from exception message
     */
    private function parseValidationErrors(string $message): array
    {
        // Extract individual error lines
        $lines = explode("\n", $message);
        $errors = [];

        foreach ($lines as $line) {
            $line = trim($line);
            if (!empty($line) && str_starts_with($line, '•')) {
                $errors[] = trim(str_replace('•', '', $line));
            } elseif (str_contains($line, 'validation failed')) {
                continue;
            } elseif (!empty($line)) {
                $errors[] = $line;
            }
        }

        return $errors ?: [trim(explode("\n", $message)[0])];
    }
}
