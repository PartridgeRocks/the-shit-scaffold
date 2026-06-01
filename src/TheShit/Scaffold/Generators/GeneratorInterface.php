<?php

namespace TheShit\Scaffold\Generators;

use TheShit\Scaffold\Config\ScaffoldConfig;

/**
 * Interface for code generators
 */
interface GeneratorInterface
{
    /**
     * Generate code from configuration
     *
     * @return array{status: string, files: array, message: string, errors?: array}
     */
    public function generate(): array;
}
