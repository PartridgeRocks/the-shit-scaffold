<?php

namespace TheShit\Scaffold\Config;

use InvalidArgumentException;

class ScaffoldConfig
{
    private array $config;

    private array $validColumnTypes = [
        // Text types
        'string', 'text', 'longText', 'email', 'url', 'uuid', 'ulid',
        // Numeric types
        'integer', 'bigInteger', 'tinyInteger', 'smallInteger', 'decimal', 'float', 'double',
        // Boolean/Enum
        'boolean', 'enum',
        // Date/Time
        'date', 'dateTime', 'timestamp', 'time', 'year',
        // Special
        'json', 'jsonb', 'binary', 'ipAddress', 'macAddress', 'foreignId',
    ];

    private array $reservedColumns = ['id', 'created_at', 'updated_at', 'deleted_at'];

    public function __construct(string|array $config)
    {
        if (is_string($config)) {
            if (!file_exists($config)) {
                throw new InvalidArgumentException("Config file not found: {$config}");
            }
            $this->config = $this->parseJsonFile($config);
        } else {
            $this->config = $config;
        }

        $this->validate();
    }

    /**
     * Parse JSON file and return array
     */
    private function parseJsonFile(string $path): array
    {
        $content = file_get_contents($path);
        if ($content === false) {
            throw new InvalidArgumentException("Unable to read config file: {$path}");
        }

        try {
            $decoded = json_decode($content, true, flags: JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            throw new InvalidArgumentException("Invalid JSON in config file: {$e->getMessage()}");
        }

        if (!is_array($decoded)) {
            throw new InvalidArgumentException("Config must be a JSON object (dictionary), not " . gettype($decoded));
        }

        return $decoded;
    }

    /**
     * Validate the entire config structure
     */
    public function validate(): void
    {
        $errors = [];

        // Check for models key
        if (!isset($this->config['models']) || !is_array($this->config['models'])) {
            throw new InvalidArgumentException("Config must contain a 'models' object with model definitions");
        }

        if (empty($this->config['models'])) {
            throw new InvalidArgumentException("Config must define at least one model in 'models'");
        }

        // Get all model names for relationship validation
        $modelNames = array_keys($this->config['models']);

        // Validate each model
        foreach ($this->config['models'] as $modelName => $modelDef) {
            $modelErrors = $this->validateModel($modelName, $modelDef, $modelNames);
            $errors = array_merge($errors, $modelErrors);
        }

        // Check for circular relationships (basic check)
        $circularErrors = $this->validateCircularRelationships();
        $errors = array_merge($errors, $circularErrors);

        if (!empty($errors)) {
            $message = "Config validation failed:\n" . implode("\n", array_map(fn ($e) => "  • {$e}", $errors));
            throw new InvalidArgumentException($message);
        }
    }

    /**
     * Validate a single model
     */
    private function validateModel(string $modelName, mixed $modelDef, array $allModelNames): array
    {
        $errors = [];

        if (!is_array($modelDef)) {
            $errors[] = "Model '{$modelName}' must be an object";
            return $errors;
        }

        // Validate model name
        if (!$this->isPascalCase($modelName)) {
            $errors[] = "Model name '{$modelName}' must be PascalCase (e.g., 'Post', 'BlogComment')";
        }

        // Validate columns
        if (!isset($modelDef['columns']) || !is_array($modelDef['columns'])) {
            $errors[] = "Model '{$modelName}' must have a 'columns' object";
            return $errors;
        }

        if (empty($modelDef['columns'])) {
            $errors[] = "Model '{$modelName}' must define at least one column";
        }

        // Validate each column
        foreach ($modelDef['columns'] as $colName => $colType) {
            $colErrors = $this->validateColumn($modelName, $colName, $colType);
            $errors = array_merge($errors, $colErrors);
        }

        // Validate relationships if present
        if (isset($modelDef['relationships'])) {
            if (!is_array($modelDef['relationships'])) {
                $errors[] = "Model '{$modelName}' relationships must be an object";
            } else {
                $relErrors = $this->validateRelationships($modelName, $modelDef['relationships'], $allModelNames);
                $errors = array_merge($errors, $relErrors);
            }
        }

        // Validate factory states if present
        if (isset($modelDef['factory_states'])) {
            if (!is_array($modelDef['factory_states'])) {
                $errors[] = "Model '{$modelName}' factory_states must be an array";
            }
        }

        // Validate validation rules if present
        if (isset($modelDef['validation_rules'])) {
            if (!is_array($modelDef['validation_rules'])) {
                $errors[] = "Model '{$modelName}' validation_rules must be an object";
            } else {
                $ruleErrors = $this->validateValidationRules($modelName, $modelDef['validation_rules'], $modelDef['columns']);
                $errors = array_merge($errors, $ruleErrors);
            }
        }

        return $errors;
    }

    /**
     * Validate a column definition
     */
    private function validateColumn(string $modelName, string $colName, mixed $colType): array
    {
        $errors = [];

        if (!is_string($colType)) {
            $errors[] = "Column '{$modelName}.{$colName}' type must be a string, got " . gettype($colType);
            return $errors;
        }

        // Check for reserved column names
        if (in_array($colName, $this->reservedColumns)) {
            $errors[] = "Column '{$modelName}.{$colName}' uses reserved name '{$colName}'";
        }

        // Check column name is snake_case
        if (!$this->isSnakeCase($colName)) {
            $errors[] = "Column name '{$modelName}.{$colName}' must be snake_case";
        }

        // Check column type is valid
        $baseType = $this->extractBaseType($colType);
        if (!in_array($baseType, $this->validColumnTypes)) {
            $errors[] = "Column '{$modelName}.{$colName}' has invalid type '{$baseType}'. Valid types: " . implode(', ', $this->validColumnTypes);
        }

        return $errors;
    }

    /**
     * Validate relationships
     */
    private function validateRelationships(string $modelName, array $relationships, array $allModelNames): array
    {
        $errors = [];

        foreach ($relationships as $relationType => $relatedModels) {
            if (!in_array($relationType, ['belongsTo', 'hasMany', 'hasOne', 'belongsToMany'])) {
                $errors[] = "Model '{$modelName}' has invalid relationship type '{$relationType}'";
                continue;
            }

            if (!is_array($relatedModels)) {
                $errors[] = "Model '{$modelName}' relationship '{$relationType}' must be an array";
                continue;
            }

            foreach ($relatedModels as $relatedModel) {
                if (!is_string($relatedModel)) {
                    $errors[] = "Model '{$modelName}' relationship '{$relationType}' must contain string model names";
                    continue;
                }

                if (!in_array($relatedModel, $allModelNames)) {
                    $suggestions = $this->suggestModel($relatedModel, $allModelNames);
                    $suggestionText = $suggestions ? " Did you mean: " . implode(' or ', $suggestions) . "?" : "";
                    $errors[] = "Model '{$modelName}' references related model '{$relatedModel}' which does not exist in config.{$suggestionText}";
                }
            }
        }

        return $errors;
    }

    /**
     * Validate validation rules
     */
    private function validateValidationRules(string $modelName, array $rules, array $columns): array
    {
        $errors = [];

        foreach ($rules as $fieldName => $rule) {
            if (!is_string($rule)) {
                $errors[] = "Model '{$modelName}' validation rule for '{$fieldName}' must be a string";
                continue;
            }

            if (!isset($columns[$fieldName])) {
                $suggestions = $this->suggestField($fieldName, array_keys($columns));
                $suggestionText = $suggestions ? " Did you mean: " . implode(' or ', $suggestions) . "?" : "";
                $errors[] = "Model '{$modelName}' has validation rule for '{$fieldName}' which doesn't exist in columns.{$suggestionText}";
            }
        }

        return $errors;
    }

    /**
     * Check for circular relationships
     */
    private function validateCircularRelationships(): array
    {
        // Basic circular check - just warn for now, don't fail
        // Full check would require graph traversal
        return [];
    }

    /**
     * Extract base type from type string (e.g., "decimal:8,2" -> "decimal")
     */
    private function extractBaseType(string $type): string
    {
        return explode(':', $type)[0];
    }

    /**
     * Check if string is PascalCase
     */
    private function isPascalCase(string $str): bool
    {
        return (bool)preg_match('/^[A-Z][a-zA-Z0-9]*$/', $str);
    }

    /**
     * Check if string is snake_case
     */
    private function isSnakeCase(string $str): bool
    {
        return (bool)preg_match('/^[a-z0-9_]+$/', $str);
    }

    /**
     * Suggest similar model names using Levenshtein distance
     */
    private function suggestModel(string $name, array $models): array
    {
        $distances = [];
        foreach ($models as $model) {
            $distances[$model] = levenshtein($name, $model);
        }
        asort($distances);

        return array_slice(
            array_filter(array_keys($distances), fn ($m) => $distances[$m] <= 2),
            0,
            2
        );
    }

    /**
     * Suggest similar field names
     */
    private function suggestField(string $name, array $fields): array
    {
        $distances = [];
        foreach ($fields as $field) {
            $distances[$field] = levenshtein($name, $field);
        }
        asort($distances);

        return array_slice(
            array_filter(array_keys($distances), fn ($f) => $distances[$f] <= 2),
            0,
            2
        );
    }

    /**
     * Get all models from config
     */
    public function getModels(): array
    {
        return $this->config['models'] ?? [];
    }

    /**
     * Get a specific model by name
     */
    public function getModel(string $name): ?array
    {
        return $this->config['models'][$name] ?? null;
    }

    /**
     * Get settings from config
     */
    public function getSettings(): array
    {
        return $this->config['settings'] ?? [
            'resource_type' => 'filament',
            'timestamps' => true,
            'soft_deletes' => false,
        ];
    }

    /**
     * Get the entire config as array
     */
    public function toArray(): array
    {
        return $this->config;
    }
}
