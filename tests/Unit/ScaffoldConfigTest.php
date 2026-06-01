<?php

namespace Tests\Unit;

use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use TheShit\Scaffold\Config\ScaffoldConfig;

class ScaffoldConfigTest extends TestCase
{
    public function test_can_parse_valid_config_from_array()
    {
        $config = new ScaffoldConfig([
            'models' => [
                'Post' => [
                    'columns' => [
                        'title' => 'string',
                        'body' => 'text',
                        'published' => 'boolean',
                    ],
                ],
            ],
        ]);

        $this->assertNotNull($config);
        $models = $config->getModels();
        $this->assertArrayHasKey('Post', $models);
    }

    public function test_validates_model_name_must_be_pascal_case()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageMatches('/PascalCase/');

        new ScaffoldConfig([
            'models' => [
                'post' => [
                    'columns' => [
                        'title' => 'string',
                    ],
                ],
            ],
        ]);
    }

    public function test_validates_column_name_must_be_snake_case()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageMatches('/snake_case/');

        new ScaffoldConfig([
            'models' => [
                'Post' => [
                    'columns' => [
                        'PostTitle' => 'string',
                    ],
                ],
            ],
        ]);
    }

    public function test_validates_column_type_is_valid()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageMatches('/invalid type/');

        new ScaffoldConfig([
            'models' => [
                'Post' => [
                    'columns' => [
                        'title' => 'invalidtype',
                    ],
                ],
            ],
        ]);
    }

    public function test_validates_relationships_reference_existing_models()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageMatches('/does not exist/');

        new ScaffoldConfig([
            'models' => [
                'Post' => [
                    'columns' => [
                        'title' => 'string',
                    ],
                    'relationships' => [
                        'belongsTo' => ['NonExistentModel'],
                    ],
                ],
            ],
        ]);
    }

    public function test_validates_validation_rules_field_exists()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageMatches("/doesn't exist/");

        new ScaffoldConfig([
            'models' => [
                'Post' => [
                    'columns' => [
                        'title' => 'string',
                    ],
                    'validation_rules' => [
                        'nonexistent_field' => 'required|string',
                    ],
                ],
            ],
        ]);
    }

    public function test_allows_valid_relationships()
    {
        $config = new ScaffoldConfig([
            'models' => [
                'Post' => [
                    'columns' => [
                        'title' => 'string',
                    ],
                    'relationships' => [
                        'belongsTo' => ['User'],
                        'hasMany' => ['Comment'],
                    ],
                ],
                'User' => [
                    'columns' => [
                        'name' => 'string',
                    ],
                ],
                'Comment' => [
                    'columns' => [
                        'body' => 'text',
                    ],
                ],
            ],
        ]);

        $this->assertNotNull($config);
        $models = $config->getModels();
        $this->assertCount(3, $models);
    }

    public function test_get_model_returns_specific_model()
    {
        $config = new ScaffoldConfig([
            'models' => [
                'Post' => [
                    'columns' => [
                        'title' => 'string',
                    ],
                ],
            ],
        ]);

        $post = $config->getModel('Post');
        $this->assertNotNull($post);
        $this->assertArrayHasKey('columns', $post);
    }

    public function test_get_settings_returns_defaults()
    {
        $config = new ScaffoldConfig([
            'models' => [
                'Post' => [
                    'columns' => [
                        'title' => 'string',
                    ],
                ],
            ],
        ]);

        $settings = $config->getSettings();
        $this->assertTrue($settings['timestamps']);
        $this->assertFalse($settings['soft_deletes']);
        $this->assertEquals('filament', $settings['resource_type']);
    }

    public function test_throws_error_if_no_models_defined()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageMatches('/at least one model/');

        new ScaffoldConfig([
            'models' => [],
        ]);
    }

    public function test_throws_error_if_model_missing_columns()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageMatches('/must have a .columns./');

        new ScaffoldConfig([
            'models' => [
                'Post' => [
                    'relationships' => [],
                ],
            ],
        ]);
    }
}
